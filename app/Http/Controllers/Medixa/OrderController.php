<?php

namespace App\Http\Controllers\Medixa;

use App\Http\Controllers\Controller;
use App\Mail\Medixa\OrderConfirmationMail;
use App\Models\Medixa\Order;
use App\Models\Medixa\Organisation;
use App\Models\Medixa\OrganisationMember;
use App\Models\Medixa\Participant;
use App\Models\User;
use App\Services\Medixa\AccessLogger;
use App\Services\Medixa\Orders\OrderCalculator;
use App\Services\Medixa\Orders\OrderPayments;
use App\Services\Medixa\Orders\StripeCheckout;
use App\Services\Medixa\SectionPermissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** ID card / NFC wristband orders: Stripe Checkout when configured, otherwise pay by invoice. */
class OrderController extends Controller
{
    public const CANCELLABLE = ['pending_payment', 'awaiting_invoice'];

    public function index(Request $request): View
    {
        $user = $request->user();
        $orgIds = $this->managedOrganisationIds($user);

        $orders = Order::query()
            ->where(fn ($q) => $q->where('user_id', $user->id)
                ->when($orgIds, fn ($q) => $q->orWhereIn('organisation_id', $orgIds)))
            ->with(['items.participant', 'user'])
            ->latest('id')
            ->paginate(20);

        return view('medixa.orders.index', ['orders' => $orders]);
    }

    public function create(Request $request, OrderCalculator $calculator, StripeCheckout $stripe): View
    {
        $user = $request->user();

        return view('medixa.orders.create', [
            'participants' => $this->managedParticipants($user),
            'products' => $calculator->products(),
            'preselect' => (int) $request->query('participant'),
            'shippingCents' => (int) config('medixa.shipping_cents', 0),
            'freeFromCents' => (int) config('medixa.free_shipping_from_cents', 0),
            'gstRate' => (float) config('medixa.gst_rate', 0.10),
            'stripeEnabled' => $stripe->isConfigured(),
            'user' => $user,
        ]);
    }

    public function store(Request $request, OrderCalculator $calculator, StripeCheckout $stripe): Response
    {
        $user = $request->user();
        $products = $calculator->products();

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.participant_id' => ['required', 'integer'],
            'items.*.product' => ['required', 'string', Rule::in(array_keys($products))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'ship_name' => ['required', 'string', 'max:255'],
            'ship_address' => ['required', 'string', 'max:1000'],
            'ship_phone' => ['required', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'items.*.participant_id' => 'participant',
            'items.*.product' => 'product',
            'items.*.quantity' => 'quantity',
            'ship_name' => 'name',
            'ship_address' => 'delivery address',
            'ship_phone' => 'phone',
        ]);

        // Only participants the user manages (level 4) may have ID products ordered.
        $ids = collect($data['items'])->pluck('participant_id')->map(fn ($id) => (int) $id)->unique();
        $participants = Participant::query()->whereIn('id', $ids)->get()->keyBy('id');
        $permissions = app(SectionPermissions::class);
        foreach ($ids as $id) {
            $participant = $participants->get($id);
            abort_unless($participant && $permissions->canManage($user, $participant), 403);
        }

        $totals = $calculator->calculate($data['items']);
        $useStripe = $stripe->isConfigured();

        $order = DB::transaction(function () use ($user, $data, $totals, $useStripe): Order {
            $order = Order::query()->create([
                'user_id' => $user->id,
                'organisation_id' => Organisation::currentFor($user)?->id,
                'status' => $useStripe ? 'pending_payment' : 'awaiting_invoice',
                'payment_method' => $useStripe ? 'stripe' : 'invoice',
                'subtotal_cents' => $totals['subtotal_cents'],
                'shipping_cents' => $totals['shipping_cents'],
                'gst_cents' => $totals['gst_cents'],
                'total_cents' => $totals['total_cents'],
                'currency' => $totals['currency'],
                'ship_name' => $data['ship_name'],
                'ship_address' => $data['ship_address'],
                'ship_phone' => $data['ship_phone'],
                'notes' => $data['notes'] ?? null,
            ]);
            $order->items()->createMany($totals['lines']);

            return $order;
        });
        $order->load('items.participant', 'user');

        $logger = app(AccessLogger::class);
        foreach ($order->items->groupBy('participant_id') as $participantId => $items) {
            $detail = 'Order '.$order->reference.': '.$items->map(fn ($i) => $i->quantity.' x '.$i->productName())->implode(', ');
            $logger->log($participants->get((int) $participantId), 'order_placed', null, null, $detail);
        }

        try {
            Mail::to($user->email)->send(new OrderConfirmationMail($order));
        } catch (Throwable $e) {
            Log::warning('Medixa order confirmation mail failed', ['order' => $order->reference, 'error' => $e->getMessage()]);
        }

        if (! $useStripe) {
            return redirect()->route('medixa.orders.show', $order)
                ->with('status', 'Order '.$order->reference.' placed. We\'ll email an invoice.');
        }

        try {
            $session = $stripe->createSession($order);
        } catch (Throwable $e) {
            Log::error('Medixa Stripe checkout failed', ['order' => $order->reference, 'error' => $e->getMessage()]);

            return redirect()->route('medixa.orders.show', $order)
                ->withErrors(['payment' => 'We could not start the card payment. Please try "Pay now" again in a moment.']);
        }

        $order->forceFill(['stripe_session_id' => $session['id']])->save();

        return redirect()->away($session['url']);
    }

    public function show(Request $request, Order $order, StripeCheckout $stripe, OrderPayments $payments): View
    {
        $this->authorizeView($request->user(), $order);

        // Never trust ?paid=1: confirm with Stripe, or wait for the webhook.
        $processing = false;
        if ($request->boolean('paid') && $order->status === 'pending_payment') {
            if ($order->stripe_session_id && $stripe->isConfigured()) {
                try {
                    $session = $stripe->retrieveSession($order->stripe_session_id);
                    if (($session['payment_status'] ?? null) === 'paid') {
                        $payments->markPaid($order, $session['payment_intent'] ?? null);
                    }
                } catch (Throwable $e) {
                    Log::warning('Medixa Stripe session lookup failed', ['order' => $order->reference, 'error' => $e->getMessage()]);
                }
            }
            $processing = $order->status === 'pending_payment';
        }

        $order->load('items.participant', 'user');

        return view('medixa.orders.show', [
            'order' => $order,
            'processing' => $processing,
            'canCancel' => in_array($order->status, self::CANCELLABLE, true),
            'canPay' => $order->status === 'pending_payment' && $order->payment_method === 'stripe' && $stripe->isConfigured(),
        ]);
    }

    /** Starts a new Checkout Session for an unpaid Stripe order (e.g. after cancelling on Stripe). */
    public function pay(Request $request, Order $order, StripeCheckout $stripe): Response
    {
        $this->authorizeView($request->user(), $order);
        abort_unless($order->status === 'pending_payment' && $order->payment_method === 'stripe' && $stripe->isConfigured(), 404);

        try {
            $session = $stripe->createSession($order->load('items.participant', 'user'));
        } catch (Throwable $e) {
            Log::error('Medixa Stripe checkout failed', ['order' => $order->reference, 'error' => $e->getMessage()]);

            return back()->withErrors(['payment' => 'We could not start the card payment. Please try again in a moment.']);
        }

        $order->forceFill(['stripe_session_id' => $session['id']])->save();

        return redirect()->away($session['url']);
    }

    public function cancel(Request $request, Order $order, StripeCheckout $stripe): RedirectResponse
    {
        $this->authorizeView($request->user(), $order);

        if (! in_array($order->status, self::CANCELLABLE, true)) {
            return redirect()->route('medixa.orders.show', $order)
                ->withErrors(['order' => 'This order can no longer be cancelled.']);
        }

        if ($order->stripe_session_id && $stripe->isConfigured()) {
            try {
                $stripe->expireSession($order->stripe_session_id);
            } catch (Throwable $e) {
                // Already expired / completed: the webhook handles a late payment.
            }
        }

        $order->forceFill(['status' => 'cancelled'])->save();

        foreach ($order->items()->with('participant')->get()->pluck('participant')->filter()->unique('id') as $participant) {
            app(AccessLogger::class)->log($participant, 'order_cancelled', null, null, 'Order '.$order->reference.' cancelled');
        }

        return redirect()->route('medixa.orders.show', $order)->with('status', 'Order '.$order->reference.' cancelled.');
    }

    private function authorizeView(User $user, Order $order): void
    {
        $allowed = (int) $order->user_id === (int) $user->id
            || ($order->organisation_id && $order->organisation?->isManagedBy($user));

        abort_unless($allowed, 403);
    }

    /** @return array<int, int> */
    private function managedOrganisationIds(User $user): array
    {
        $owned = Organisation::query()->where('owner_user_id', $user->id)->pluck('id');
        $managed = OrganisationMember::query()
            ->where('user_id', $user->id)
            ->where('level', '>=', (int) config('medixa.manage_level', 4))
            ->pluck('organisation_id');

        return $owned->merge($managed)->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** @return Collection<int, Participant> */
    private function managedParticipants(User $user): Collection
    {
        $permissions = app(SectionPermissions::class);

        return Participant::query()->accessibleBy($user)
            ->orderBy('first_name')->orderBy('last_name')
            ->get()
            ->filter(fn (Participant $p) => $permissions->canManage($user, $p))
            ->values();
    }
}
