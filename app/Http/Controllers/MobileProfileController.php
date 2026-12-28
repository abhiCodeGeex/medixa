<?php

namespace App\Http\Controllers;

use App\Models\ChecklistItem;
use App\Models\Client;
use App\Models\AnaItemAnalytics;
use App\Models\FormBuilderAnswer;
use App\Models\FormBuilderQuestion;
use App\Models\FormBuilderRecipient;
use App\Models\Participant;
use App\Models\Profile;
use App\Models\CollectedContact;
use App\Services\AnalyticsApiService;
use App\Services\FormBuilderService;
use App\Services\MobileProfileViewResolver;
use App\Services\ProfileQrService;
use App\Support\PortalProfilePreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MobileProfileController extends Controller
{
    /** Largest single visitor upload the app will store (PHP's own limits apply first). */
    // Matches upload_max_filesize in docker/php/conf.d/zz-performance.ini. Photos are
    // downscaled in the browser before they are sent, so this is a backstop against a
    // genuinely huge file rather than a limit visitors are expected to meet.
    public const MAX_UPLOAD_BYTES = 50 * 1024 * 1024;

    public function show(Request $request, string $clientUrl, int $profileId, ProfileQrService $qrService, AnalyticsApiService $analytics, MobileProfileViewResolver $views): View|RedirectResponse
    {
        // A retired code (deleted profile - CodeReleaseService never reuses its number): every
        // sticker and TinyURL ever made for it still leads here, so say plainly that it is no
        // longer active rather than a bare 404.
        if ($this->isRetiredCode($clientUrl, $profileId)) {
            return view('scan.retired');
        }

        $profile = $this->resolveProfile($clientUrl, $profileId, eager: true);
        $portalPreview = PortalProfilePreview::canBypassScanRestrictions($profile);

        if ($portalPreview) {
            PortalProfilePreview::applyDraft($profile);
        }

        if ($profile->isExpired() && ! $portalPreview) {
            return view('scan.expired', compact('profile'));
        }

        // Password gate applies to live scans and portal preview (legacy mobile behaviour), and
        // it comes first: legacy checked `protect` (mobile.php:268) before it looked at the code
        // type, so a password-protected URL-link code asked for the password rather than
        // forwarding the scanner straight to its destination.
        if ($profile->protect && ! $this->isUnlocked($profile)) {
            return view('scan.password', [
                'profile' => $profile,
                'clientUrl' => $clientUrl,
                'portalPreview' => $portalPreview || PortalProfilePreview::isPreviewRequest(),
            ]);
        }

        if ($redirectUrl = $this->codeRedirectUrl($profile)) {
            if (! $portalPreview) {
                // Legacy records the scan for URL-link codes too, and (when data collection is
                // enabled) captures the visitor BEFORE redirecting to the destination URL.
                $analytics->ensureAnalyticKey($profile, $qrService->profileUrl($profile));
                $this->recordScanHit($request, $profile);

                if ($profile->enable_data_collection && $this->needsVisitorInfo($profile)) {
                    return view('scan.code-redirect', [
                        'profile' => $profile,
                        'clientUrl' => $clientUrl,
                        'redirectUrl' => $redirectUrl,
                        'publicMediaUrl' => fn (?string $path): ?string => \App\Support\PublicMediaPath::url($path),
                    ]);
                }

                return redirect()->away($redirectUrl);
            }
        }

        $scanHitId = null;

        if (! $portalPreview) {
            // Legacy registers the URL on create; backfill analytic_key here for any
            // profile that still lacks one (idempotent once stored).
            $analytics->ensureAnalyticKey($profile, $qrService->profileUrl($profile));
            $scanHitId = $this->recordScanHit($request, $profile);
        }

        $questions = FormBuilderQuestion::query()
            ->with(['questionType', 'options'])
            ->where('profile_id', $profile->id)
            ->orderBy('question_order')
            ->get();

        $payload = [
            'profile' => $profile,
            'clientUrl' => $clientUrl,
            'questions' => $questions,
            'nameHeading' => $views->nameHeading($profile),
            'portalPreview' => $portalPreview,
            'needsVisitorInfo' => $portalPreview ? false : $this->needsVisitorInfo($profile),
            // Legacy blanks the page content when scanned outside the activation window.
            'withinActivationWindow' => $portalPreview ? true : $profile->isWithinActivationWindow(),
            'scanHitId' => $scanHitId,
            'publicMediaUrl' => fn (?string $path): ?string => \App\Support\PublicMediaPath::url($path),
            'youtubeEmbedUrl' => fn (string $videoName): ?string => $this->youtubeEmbedUrl($videoName),
        ];

        return view($views->viewFor($profile), $payload);
    }

    public function unlock(Request $request, string $clientUrl, int $profileId): RedirectResponse
    {
        $profile = $this->resolveProfile($clientUrl, $profileId);

        $password = (string) $request->input('password', '');

        if ($this->profilePasswordMatches($profile, $password)) {
            session()->put($this->unlockSessionKey($profile), true);

            // Keep portal iframe preview query so unlock returns to the phone preview.
            if (
                $request->boolean('portal_preview')
                || $request->input('ask_for_location') === 'no'
            ) {
                return redirect()->to(
                    route('scan.show', [$clientUrl, $profileId])
                    .'?ask_for_location=no&portal_preview=1&_='.time()
                );
            }

            return redirect()->route('scan.show', [$clientUrl, $profileId]);
        }

        return back()->withErrors(['password' => 'Incorrect password.']);
    }

    /**
     * Live Kohana stores profile unlock passwords as plain text.
     * Newer saves may hash them — accept both.
     */
    protected function profilePasswordMatches(Profile $profile, string $password): bool
    {
        $stored = (string) ($profile->password ?? '');

        if ($stored === '' || $password === '') {
            return false;
        }

        if (Hash::isHashed($stored)) {
            return Hash::check($password, $stored);
        }

        return hash_equals($stored, $password);
    }

    public function storeVisitor(Request $request, string $clientUrl, int $profileId): RedirectResponse
    {
        $profile = $this->resolveProfile($clientUrl, $profileId);

        // Legacy JS validation: a supplied mobile must be exactly 10 digits.
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'surname' => ['nullable', 'string', 'max:255'],
            'mobile' => ['nullable', 'digits:10'],
            'email' => ['nullable', 'email', 'max:255'],
            // Legacy field aliases still accepted from older scan markup.
            'user_name' => ['nullable', 'string', 'max:255'],
            'user_email' => ['nullable', 'email', 'max:255'],
            'user_mobile' => ['nullable', 'digits:10'],
        ]);

        $name = trim((string) ($validated['name'] ?? $validated['user_name'] ?? ''));
        $surname = trim((string) ($validated['surname'] ?? ''));
        $mobile = trim((string) ($validated['mobile'] ?? $validated['user_mobile'] ?? ''));
        $email = trim((string) ($validated['email'] ?? $validated['user_email'] ?? ''));

        // Legacy addUserInfo stores a row only when name OR mobile OR email is non-empty.
        if ($name !== '' || $mobile !== '' || $email !== '') {
            CollectedContact::query()->create([
                'id_profile' => $profile->id,
                'name' => $name,
                'surname' => $surname,
                'mobile' => $mobile,
                'email' => $email,
                'created_at' => $this->visitorLocalTime($request),
            ]);
        }

        session()->put('user_info', (string) $profile->id);

        // Legacy suppresses the popup across sessions via the isContactDialog cookie.
        \Illuminate\Support\Facades\Cookie::queue('visitor_info_'.$profile->id, '1', 60 * 24 * 365);

        // Legacy: a URL-link code redirects to its destination after capturing the visitor.
        if ($profile->typeSlug() === 'code' && ($destination = $this->codeRedirectUrl($profile))) {
            return redirect()->away($destination);
        }

        return redirect()->route('scan.show', [$clientUrl, $profileId]);
    }

    public function storeFormAnswer(Request $request, string $clientUrl, int $profileId, FormBuilderService $formBuilder): RedirectResponse
    {
        $profile = $this->resolveProfile($clientUrl, $profileId);

        $validated = $request->validate([
            'answers' => ['nullable', 'array'],
            'answers.*' => ['nullable'],
            'answers_meta' => ['nullable', 'array'],
            'answers_sig_text' => ['nullable', 'array'],
            'answers_sig_text.*' => ['nullable', 'string', 'max:5000'],
            // answers_file[qid] is a single file (SWMS) OR answers_file[qid][] an array (multi-upload);
            // validity + size are checked per file in the loop below.
            'answers_file' => ['nullable', 'array'],
            'session_id' => ['nullable', 'string', 'max:100'],
            'app_user_firstname' => ['nullable', 'string', 'max:100'],
            'app_user_lastname' => ['nullable', 'string', 'max:100'],
            'app_user_email' => ['nullable', 'email', 'max:255'],
            'app_user_mobile' => ['nullable', 'string', 'max:50'],
        ]);

        $questions = FormBuilderQuestion::query()
            ->where('profile_id', $profile->id)
            ->get()
            ->keyBy('question_id');

        $displayOnlyTypes = [2, 10, 11, 12, 13, 14, 20, 21];
        $sessionId = $validated['session_id'] ?? (string) Str::uuid();

        $answerMap = $validated['answers'] ?? [];
        $rawAnswers = $answerMap;
        $uploadedFilePaths = [];
        // Reasons any attachment could NOT be stored. Never dropped on the floor: a photo
        // that does not make it must be reported back to the visitor.
        $uploadIssues = [];

        foreach ($validated['answers_sig_text'] ?? [] as $questionId => $sigText) {
            if (filled($sigText) && empty($answerMap[$questionId])) {
                $answerMap[$questionId] = $sigText;
            }
        }

        foreach ($validated['answers_meta'] ?? [] as $questionId => $meta) {
            if (! is_array($meta)) {
                continue;
            }

            // Signatures arrive as canvas data URIs. Persist them as real PNG files so the
            // email (clients block data: images), web response and PDF can all render them.
            foreach ($meta as $metaKey => $metaValue) {
                if (is_string($metaValue) && str_starts_with($metaValue, 'data:image')) {
                    $storedSig = $this->storeSignatureImage($metaValue, (int) $profile->id);
                    if ($storedSig !== null) {
                        $meta[$metaKey] = $storedSig;
                    }
                }
            }

            $question = $questions->get((int) $questionId);

            // SWMS (type 22) and repeatable signatures (type 16) have dedicated passes below that
            // group each entry into its own delimited instance — skip the generic flattening here.
            if ($question && in_array((int) $question->question_type_id, [16, 22], true)) {
                continue;
            }

            // Legacy Covid check-in stores fields joined with ::: in fixed order.
            if ($question && (int) $question->question_type_id === 25) {
                $parts = [
                    (string) ($meta['visitor_name'] ?? ''),
                    (string) ($meta['visitor_phone'] ?? ''),
                    (string) ($meta['checkin_date'] ?? ''),
                    (string) ($meta['checkin_time'] ?? ''),
                    (string) ($meta['venue_name'] ?? ''),
                    (string) ($meta['venue_address'] ?? ''),
                    (string) ($meta['location_type'] ?? ''),
                ];

                $extra = (string) ($meta['vehicle_or_other'] ?? '');
                if ($extra !== '' || in_array($parts[6], ['Vehicle', 'Other'], true)) {
                    $parts[] = $extra;
                }

                $answerMap[$questionId] = implode(':::', $parts);

                continue;
            }

            $parts = [];
            foreach ($meta as $key => $value) {
                if (is_array($value)) {
                    // Repeatable sub-fields (e.g. participant employer[]) arrive as arrays.
                    $joined = implode(', ', array_filter(
                        array_map(fn ($v): string => trim((string) $v), $value),
                        fn (string $v): bool => $v !== '',
                    ));
                    if ($joined !== '') {
                        $parts[] = ucfirst(str_replace('_', ' ', (string) $key)).': '.$joined;
                    }
                } elseif (filled($value) && is_scalar($value)) {
                    $parts[] = ucfirst(str_replace('_', ' ', (string) $key)).': '.$value;
                }
            }

            if ($parts === []) {
                continue;
            }

            $metaText = implode(' | ', $parts);
            $existing = $answerMap[$questionId] ?? null;

            if (is_array($existing)) {
                $answerMap[$questionId] = array_merge($existing, ['_meta' => $metaText]);
            } elseif (filled($existing)) {
                $answerMap[$questionId] = trim((string) $existing.' | '.$metaText);
            } else {
                $answerMap[$questionId] = $metaText;
            }
        }

        $files = $request->file('answers_file') ?? [];

        foreach ($files as $questionId => $file) {
            // SWMS (type 22) photos are stored per hazard row in the dedicated SWMS pass below.
            $fileQuestion = $questions->get((int) $questionId);
            if ($fileQuestion && (int) $fileQuestion->question_type_id === 22) {
                continue;
            }

            // "Add another" upload sends an array of files; SWMS sends a single file.
            $fileList = is_array($file) ? $file : [$file];
            $storedPaths = [];

            foreach ($fileList as $singleFile) {
                $stored = $this->storeFormUpload($singleFile, (int) $profile->id, $uploadIssues);
                if ($stored !== null) {
                    $storedPaths[] = $stored;
                    $uploadedFilePaths[] = $stored;
                }
            }

            if ($storedPaths === []) {
                continue;
            }

            $pathStr = implode(', ', $storedPaths);
            $existing = $answerMap[$questionId] ?? null;
            $answerMap[$questionId] = filled($existing)
                ? trim((string) $existing.' | File: '.$pathStr)
                : $pathStr;
        }

        // SWMS (type 22): store every hazard row as its own delimited instance so the email,
        // print page and PDF can render the rows divided (SWMS #1 — divider — SWMS #2 …)
        // instead of merging each field's values. Photos are aligned to their hazard row.
        foreach ($questions as $swmsQuestion) {
            if ((int) $swmsQuestion->question_type_id !== 22) {
                continue;
            }

            $qid = $swmsQuestion->question_id;
            $meta = $validated['answers_meta'][$qid] ?? $validated['answers_meta'][(string) $qid] ?? [];
            if (! is_array($meta)) {
                $meta = [];
            }

            // Mobile-form meta key => compact stored slug, in on-screen field order.
            $swmsFields = [
                'task' => 'task',
                'potential_hazards' => 'hazards',
                'risk_score_before' => 'risk_before',
                'control_measures' => 'control',
                'risk_score_after' => 'risk_after',
            ];

            // Store each hazard row's photos (legacy allows MULTIPLE per input), keeping the
            // row index for alignment. Rows arrive as answers_file[qid][rowIdx][] — but a
            // legacy-shaped flat answers_file[qid][] still works (one file per row).
            $swmsPhotos = [];
            foreach ($this->swmsUploadedFilesByRow($request, $qid) as $rowIndex => $fileList) {
                $storedRow = [];

                foreach ($fileList as $singleFile) {
                    $stored = $this->storeFormUpload($singleFile, (int) $profile->id, $uploadIssues);
                    if ($stored !== null) {
                        $storedRow[] = $stored;
                        $uploadedFilePaths[] = $stored;
                    }
                }

                if ($storedRow !== []) {
                    $swmsPhotos[(int) $rowIndex] = implode(',', $storedRow);
                }
            }

            // Number of hazard rows submitted (max across all fields and photos).
            $rowCount = 0;
            foreach ($swmsFields as $metaKey => $slug) {
                if (is_array($meta[$metaKey] ?? null)) {
                    $rowCount = max($rowCount, count($meta[$metaKey]));
                }
            }
            if ($swmsPhotos !== []) {
                $rowCount = max($rowCount, max(array_keys($swmsPhotos)) + 1);
            }

            $instances = [];
            for ($i = 0; $i < $rowCount; $i++) {
                $segments = [];
                foreach ($swmsFields as $metaKey => $slug) {
                    $value = trim((string) ($meta[$metaKey][$i] ?? ''));
                    // Keep user text off our delimiters (latin1-safe ASCII sentinels).
                    $value = str_replace(['@@SWMS@@', '@@F@@'], ' ', $value);
                    if ($value !== '') {
                        $segments[] = $slug.'='.$value;
                    }
                }
                if (isset($swmsPhotos[$i])) {
                    $segments[] = 'photo='.$swmsPhotos[$i];
                }
                if ($segments !== []) {
                    $instances[] = implode('@@F@@', $segments);
                }
            }

            if ($instances !== []) {
                $answerMap[$qid] = implode('@@SWMS@@', $instances);
            } else {
                unset($answerMap[$qid]);
            }
        }

        // Signature (type 16): store each repeatable entry as its own "@@ROW@@"-delimited instance
        // of "@@F@@"-delimited "slug=value" fields (name/employer/email/phone/signature) so the
        // report / email / PDF can render each signature divided.
        foreach ($questions as $sigQuestion) {
            if ((int) $sigQuestion->question_type_id !== 16) {
                continue;
            }

            $qid = $sigQuestion->question_id;
            $meta = $validated['answers_meta'][$qid] ?? $validated['answers_meta'][(string) $qid] ?? [];
            if (! is_array($meta)) {
                $meta = [];
            }

            $sigFields = ['name', 'employer', 'email', 'phone', 'signature'];

            $rowCount = 0;
            foreach ($sigFields as $field) {
                if (is_array($meta[$field] ?? null)) {
                    $rowCount = max($rowCount, count($meta[$field]));
                }
            }

            $instances = [];
            for ($i = 0; $i < $rowCount; $i++) {
                $segments = [];
                foreach ($sigFields as $field) {
                    $value = trim((string) ($meta[$field][$i] ?? ''));
                    $value = str_replace(['@@ROW@@', '@@F@@'], ' ', $value);
                    // Persist drawn signatures as PNG files (data: images are blocked by
                    // email clients and bloat the answer column).
                    if ($field === 'signature' && str_starts_with($value, 'data:image')) {
                        $storedSig = $this->storeSignatureImage($value, (int) $profile->id);
                        if ($storedSig !== null) {
                            $value = $storedSig;
                        } else {
                            $value = '';
                        }
                    }
                    if ($value !== '') {
                        $segments[] = $field.'='.$value;
                    }
                }
                if ($segments !== []) {
                    $instances[] = implode('@@F@@', $segments);
                }
            }

            if ($instances !== []) {
                $answerMap[$qid] = implode('@@ROW@@', $instances);
            } else {
                unset($answerMap[$qid]);
            }
        }

        // Collect EVERY missing mandatory question (keyed per question) so the form can
        // highlight the exact fields and scroll to the first one — never fail silently.
        $missingMandatory = [];

        foreach ($questions as $question) {
            if (! $question->is_mandatory) {
                continue;
            }

            if (in_array((int) $question->question_type_id, $displayOnlyTypes, true)) {
                continue;
            }

            $questionId = $question->question_id;
            $answer = $answerMap[$questionId] ?? null;
            $typeId = (int) $question->question_type_id;
            $rawMeta = $validated['answers_meta'][$questionId] ?? $validated['answers_meta'][(string) $questionId] ?? [];
            $rawMeta = is_array($rawMeta) ? $rawMeta : [];

            // Grid: every row needs an answer, not just one of them.
            if ($typeId === 7) {
                $rowNames = $question->options
                    ->where('question_option_type_id', 5)
                    ->pluck('option_name')
                    ->map(fn ($name): string => (string) $name)
                    ->all();

                if ($rowNames !== []) {
                    $gridAnswer = is_array($rawAnswers[$questionId] ?? null) ? $rawAnswers[$questionId] : [];
                    foreach ($rowNames as $rowName) {
                        if (! filled($gridAnswer[$rowName] ?? null)) {
                            $missingMandatory[(int) $questionId] = \App\Support\FormSubmissionPresenter::label($question);
                            break;
                        }
                    }

                    continue;
                }
            }

            // Signature panel: a typed name is not a signature. Every entry needs its drawing, and
            // (legacy parity) every part switched on for it - name, employer, email, phone.
            if ($typeId === 16) {
                $signatures = is_array($rawMeta['signature'] ?? null) ? $rawMeta['signature'] : [];
                $incomplete = $signatures === [] || ! $this->allFilled($signatures);

                $parts = array_filter([
                    'name' => (bool) $question->include_name,
                    'employer' => (bool) $question->include_employer,
                    'email' => (bool) $question->include_email,
                    'phone' => (bool) $question->include_phone,
                ]);
                foreach (array_keys($parts) as $part) {
                    $values = is_array($rawMeta[$part] ?? null) ? $rawMeta[$part] : [];
                    if (count($values) < max(1, count($signatures)) || ! $this->allFilled($values)) {
                        $incomplete = true;
                    }
                }

                if ($incomplete) {
                    $missingMandatory[(int) $questionId] = \App\Support\FormSubmissionPresenter::label($question);
                }

                continue;
            }

            // Participant name: the name, the employer (when switched on) and the drawing (when
            // there is a pad) are all required - for every participant entered.
            if ($typeId === 18) {
                // The original names, not $answer: employer/signature text is merged into that.
                $rawNames = $rawAnswers[$questionId] ?? null;
                $names = is_array($rawNames) ? array_values($rawNames) : [$rawNames];
                $incomplete = $names === [] || ! $this->allFilled($names);

                if ($question->participant_include_employer) {
                    $employers = $rawMeta['employer'] ?? null;
                    $employers = is_array($employers) ? $employers : [$employers];
                    if (count($employers) < count($names) || ! $this->allFilled($employers)) {
                        $incomplete = true;
                    }
                }

                if ($question->participant_include_signature && ! filled($rawMeta['signature'] ?? null)) {
                    $incomplete = true;
                }

                if ($incomplete) {
                    $missingMandatory[(int) $questionId] = \App\Support\FormSubmissionPresenter::label($question);
                }

                continue;
            }

            if (is_array($answer)) {
                $hasValue = false;

                foreach ($answer as $value) {
                    if (is_array($value)) {
                        if (array_filter($value, fn ($v) => filled($v)) !== []) {
                            $hasValue = true;
                            break;
                        }
                    } elseif (filled($value)) {
                        $hasValue = true;
                        break;
                    }
                }

                if (! $hasValue) {
                    $missingMandatory[(int) $questionId] = \App\Support\FormSubmissionPresenter::label($question);
                }

                continue;
            }

            if (! filled($answer)) {
                $missingMandatory[(int) $questionId] = \App\Support\FormSubmissionPresenter::label($question);
            }
        }

        if ($missingMandatory !== []) {
            $names = array_values($missingMandatory);
            $summary = 'Please complete the highlighted mandatory field'.(count($names) === 1 ? '' : 's').': '
                .implode(', ', array_slice($names, 0, 5))
                .(count($names) > 5 ? ' and '.(count($names) - 5).' more' : '').'.';

            $errors = ['form' => $summary];
            foreach ($missingMandatory as $qid => $label) {
                $errors['q_'.$qid] = 'This field is required.';
            }

            return back()->withErrors($errors)->withInput();
        }

        $savedAnswers = [];
        $submittedAt = $this->visitorLocalTime($request);

        foreach ($answerMap as $questionId => $answer) {
            $question = $questions->get((int) $questionId);

            if ($question && in_array((int) $question->question_type_id, $displayOnlyTypes, true)) {
                continue;
            }

            if (is_array($answer)) {
                $parts = [];
                foreach ($answer as $row => $col) {
                    if (is_array($col)) {
                        $col = implode(': ', array_filter($col, fn ($v) => filled($v)));
                    }
                    if (filled($col)) {
                        // Grid rows carry a string label ("Row: value"); the "_meta" key holds
                        // participant/signature sub-fields and renders as plain text. Keep the
                        // separator ASCII — form_builder_answers is a latin1 column and a
                        // non-latin1 char (e.g. an arrow) makes the insert fail.
                        $parts[] = (is_string($row) && $row !== '_meta') ? "{$row}: {$col}" : (string) $col;
                    }
                }
                $answer = implode('; ', array_filter($parts, fn ($v) => filled($v)));
            }

            if (! filled($answer)) {
                continue;
            }

            $formBuilder->createAnswer([
                'question_id' => (int) $questionId,
                'profile_id' => $profile->id,
                'question_answer' => (string) $answer,
                'session_id' => $sessionId,
                'date_time' => $submittedAt,
                'app_user_firstname' => $validated['app_user_firstname'] ?? null,
                'app_user_lastname' => $validated['app_user_lastname'] ?? null,
                'app_user_email' => $validated['app_user_email'] ?? null,
                'app_user_mobile' => $validated['app_user_mobile'] ?? null,
            ]);

            $savedAnswers[(int) $questionId] = (string) $answer;
        }

        // Legacy type-24 "Add recipient": every entered email also gets the submission.
        $additionalRecipients = [];
        foreach ($questions as $question) {
            if ((int) $question->question_type_id !== 24) {
                continue;
            }
            $raw = $rawAnswers[$question->question_id] ?? $rawAnswers[(string) $question->question_id] ?? null;
            foreach ((is_array($raw) ? $raw : [$raw]) as $candidate) {
                $email = strtolower(trim((string) $candidate));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $additionalRecipients[] = $email;
                }
            }
        }

        $this->markParticipatedParticipants(
            $profile,
            $questions,
            $rawAnswers,
            $validated['answers_meta'] ?? [],
        );
        $this->notifyFormSubmissionRecipients($profile, $sessionId, $questions, $savedAnswers, $additionalRecipients, $uploadedFilePaths);

        $response = redirect()
            ->route('scan.show', [$clientUrl, $profileId])
            ->with('form_submitted', true);

        if ($uploadIssues !== []) {
            $response->with('form_upload_warning', array_values(array_unique($uploadIssues)));
        }

        return $response;
    }

    /**
     * Every value present and non-blank (one per "Add another" entry).
     *
     * @param  array<int|string, mixed>  $values
     */
    protected function allFilled(array $values): bool
    {
        foreach ($values as $value) {
            if (! filled(is_string($value) ? trim($value) : $value)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Store one visitor upload, or record WHY it could not be stored.
     *
     * This must never fail quietly. PHP rejects anything over upload_max_filesize before
     * the application sees it (UPLOAD_ERR_INI_SIZE) and hands over an invalid file — which
     * is how photos taken on a phone used to vanish while the typed answers saved fine.
     *
     * @param  list<string>  $issues
     */
    protected function storeFormUpload(mixed $file, int $profileId, array &$issues): ?string
    {
        if (! $file instanceof UploadedFile) {
            return null;
        }

        $name = trim((string) $file->getClientOriginalName());
        $name = $name !== '' ? $name : 'photo';

        if (! $file->isValid()) {
            $issues[] = $name.' - '.$file->getErrorMessage();

            return null;
        }

        if ($file->getSize() > self::MAX_UPLOAD_BYTES) {
            $issues[] = $name.' - larger than '.(int) (self::MAX_UPLOAD_BYTES / 1048576).'MB';

            return null;
        }

        try {
            $stored = $file->store('form-uploads/'.$profileId, 'public');
        } catch (\Throwable $e) {
            report($e);
            $stored = false;
        }

        if (! is_string($stored) || $stored === '') {
            $issues[] = $name.' - could not be saved on the server';

            return null;
        }

        return $stored;
    }

    public function checkChecklistItem(Request $request, string $clientUrl, int $profileId, int $itemId): RedirectResponse
    {
        $profile = $this->resolveProfile($clientUrl, $profileId);

        ChecklistItem::query()
            ->where('profile_id', $profile->id)
            ->where('id', $itemId)
            ->firstOrFail()
            ->update(['datetime' => now()]);

        return redirect()->route('scan.show', [$clientUrl, $profileId]);
    }

    public function uncheckChecklistItem(Request $request, string $clientUrl, int $profileId, int $itemId): RedirectResponse
    {
        $profile = $this->resolveProfile($clientUrl, $profileId);

        ChecklistItem::query()
            ->where('profile_id', $profile->id)
            ->where('id', $itemId)
            ->firstOrFail()
            ->update(['datetime' => null]);

        return redirect()->route('scan.show', [$clientUrl, $profileId]);
    }

    /**
     * Collect SWMS (type 22) hazard-row uploads keyed by row index.
     *
     * Accepts answers_file[qid][row][] (current), nested multi-file rows, and the legacy
     * flat answers_file[qid][] shape (one file per row, in order).
     *
     * @return array<int, list<UploadedFile>>
     */
    protected function swmsUploadedFilesByRow(Request $request, int $qid): array
    {
        $byRow = [];

        $bucket = $request->file('answers_file.'.$qid);
        if ($bucket === null) {
            $bucket = data_get($request->allFiles(), 'answers_file.'.$qid)
                ?? data_get($request->allFiles(), 'answers_file.'.(string) $qid);
        }

        if ($bucket !== null) {
            $this->accumulateSwmsFileBucket($byRow, $bucket);
        }

        ksort($byRow);

        return $byRow;
    }

    /**
     * @param  array<int, list<UploadedFile>>  $byRow
     */
    protected function accumulateSwmsFileBucket(array &$byRow, mixed $bucket, ?int $rowIndex = null): void
    {
        if ($bucket instanceof UploadedFile) {
            $index = $rowIndex ?? count($byRow);
            $byRow[$index] ??= [];
            $byRow[$index][] = $bucket;

            return;
        }

        if (! is_array($bucket)) {
            return;
        }

        foreach ($bucket as $key => $item) {
            if ($item instanceof UploadedFile) {
                // A row index handed down by the parent ALWAYS wins. One level down (inside
                // answers_file[qid][row][]) the numeric key is the file's position within that
                // row — it is 0 for every row when each row carries a single photo, so letting
                // it win filed every row's photo under row 0 and every SWMS photo showed up
                // against hazard #1.
                $index = $rowIndex ?? (is_int($key) || (is_string($key) && ctype_digit($key))
                    ? (int) $key
                    : count($byRow));
                $byRow[$index] ??= [];
                $byRow[$index][] = $item;

                continue;
            }

            if (is_array($item)) {
                $index = is_int($key) || (is_string($key) && ctype_digit($key))
                    ? (int) $key
                    : $rowIndex;
                $this->accumulateSwmsFileBucket($byRow, $item, $index);
            }
        }
    }

    /**
     * Persist a canvas signature (data:image URI) as a real PNG on the public disk.
     * Returns the stored path, or null when the payload isn't a valid image.
     */
    protected function storeSignatureImage(string $dataUri, int $profileId): ?string
    {
        if (! preg_match('#^data:image/(?:png|jpe?g);base64,(.+)$#i', $dataUri, $m)) {
            return null;
        }

        $binary = base64_decode($m[1], true);

        if ($binary === false || @imagecreatefromstring($binary) === false) {
            return null;
        }

        $path = 'form-uploads/'.$profileId.'/sig_'.Str::random(12).'.png';
        Storage::disk('public')->put($path, $binary);

        return $path;
    }

    protected function isRetiredCode(string $clientUrl, int $profileId): bool
    {
        return Profile::query()
            ->whereKey($profileId)
            ->where('deleted', '1')
            ->whereHas('client', fn ($q) => $q->where('url', $clientUrl))
            ->exists();
    }

    protected function resolveProfile(string $clientUrl, int $profileId, bool $eager = false): Profile
    {
        $client = Client::query()->where('url', $clientUrl)->firstOrFail();

        $query = Profile::query()
            ->where('client_id', $client->id)
            ->where('id', $profileId)
            ->active();

        if ($eager) {
            $query->with([
                'logos',
                'logosExtra',
                'pictures',
                'picturesExtra',
                'vocProfileImages',
                'documents',
                'videos',
                'weblinks',
                'checklistItems',
                'vocDocuments',
                'equipmentType',
                'client',
                'owner',
            ]);
        }

        return $query->firstOrFail();
    }

    protected function codeRedirectUrl(Profile $profile): ?string
    {
        if ($profile->typeSlug() !== 'code') {
            return null;
        }

        // Never redirect to $profile->shorturl: for a "code" profile the short URL is the
        // TinyURL that points back at THIS scan page, so using it as the redirect target
        // creates an infinite loop (ERR_TOO_MANY_REDIRECTS). The real destination lives in
        // $profile->url (or the legacy $profile->name).
        foreach ([$profile->url, $profile->name] as $candidate) {
            if (! filled($candidate)) {
                continue;
            }

            $candidate = trim((string) $candidate);

            if (filter_var($candidate, FILTER_VALIDATE_URL)) {
                return $candidate;
            }

            if (str_starts_with($candidate, 'http://') || str_starts_with($candidate, 'https://')) {
                return $candidate;
            }
        }

        return null;
    }

    protected function isUnlocked(Profile $profile): bool
    {
        return (bool) session()->get($this->unlockSessionKey($profile), false);
    }

    protected function unlockSessionKey(Profile $profile): string
    {
        return 'scan_unlock_'.$profile->id;
    }

    protected function needsVisitorInfo(Profile $profile): bool
    {
        if (! $profile->enable_data_collection) {
            return false;
        }

        // Legacy: already-signed-in visitors aren't re-prompted (session flag or cross-session cookie).
        if (request()->cookie('visitor_info_'.$profile->id)) {
            return false;
        }

        return session()->get('user_info') !== (string) $profile->id;
    }

    protected function youtubeEmbedUrl(string $videoName): ?string
    {
        $videoId = app(\App\Services\YouTubeService::class)->parseVideoId($videoName);

        return $videoId ? 'https://www.youtube.com/embed/'.$videoId : null;
    }

    /**
     * @param  Collection<int, FormBuilderQuestion>  $questions
     * @param  array<int|string, mixed>  $savedAnswers
     * @param  array<int|string, mixed>  $answersMeta
     */
    protected function markParticipatedParticipants(
        Profile $profile,
        Collection $questions,
        array $savedAnswers,
        array $answersMeta = [],
    ): void {
        $participantQuestions = $questions->filter(
            fn (FormBuilderQuestion $question): bool => (int) $question->question_type_id === 18
        );

        if ($participantQuestions->isEmpty()) {
            return;
        }

        foreach ($participantQuestions as $question) {
            $qid = $question->question_id;
            $raw = $savedAnswers[$qid] ?? $savedAnswers[(string) $qid] ?? '';
            // "Add another" submits multiple participant names as an array — mark every one.
            $names = is_array($raw) ? $raw : [$raw];

            $meta = $answersMeta[$qid] ?? $answersMeta[(string) $qid] ?? [];
            $employersRaw = is_array($meta) ? ($meta['employer'] ?? '') : '';
            $employers = is_array($employersRaw) ? $employersRaw : [$employersRaw];

            foreach ($names as $index => $rawName) {
                $name = trim((string) $rawName);

                if ($name === '') {
                    continue;
                }

                $employer = $question->participant_include_employer
                    ? trim((string) ($employers[$index] ?? ''))
                    : '';

                Participant::query()
                    ->where('profile_id', $profile->id)
                    ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                    ->where('is_participated', false)
                    ->update([
                        'is_participated' => true,
                        'participated_date' => now()->toDateString(),
                        'employer_cmp' => $employer,
                    ]);

                // Legacy update_participant_status: a walk-up participant whose name is not yet
                // on the list is inserted as an already-participated row.
                $exists = Participant::query()
                    ->where('profile_id', $profile->id)
                    ->whereRaw('LOWER(name) = ?', [strtolower($name)])
                    ->exists();

                if (! $exists) {
                    // participant columns are all NOT NULL (no usable defaults) — set every one.
                    Participant::query()->create([
                        'profile_id' => $profile->id,
                        'name' => $name,
                        'employer_cmp' => $employer,
                        'due_date' => now()->toDateString(),
                        'participated_date' => now()->toDateString(),
                        'is_participated' => true,
                    ]);
                }
            }
        }
    }

    /**
     * "Now" on the submitter's local wall clock, as legacy saved scan-page data: its mobile
     * controller set PHP's timezone from the visitor IP (ipgeolocation.io) before every save.
     * When the IP's zone is unknown, Melbourne (the app timezone) - legacy fell back to Adelaide.
     */
    private function visitorLocalTime(Request $request): string
    {
        $zone = app(\App\Services\IpGeolocationService::class)->timezoneFor((string) ($request->ip() ?? ''));

        return now($zone ?? config('app.timezone'))->format('Y-m-d H:i:s');
    }

    /** The time this submission was saved with, so the email and PDF show the same local time. */
    private function savedSubmissionTime(string $sessionId): \Illuminate\Support\Carbon
    {
        $saved = FormBuilderAnswer::query()->where('session_id', $sessionId)->value('date_time');

        return $saved ? \Illuminate\Support\Carbon::parse((string) $saved) : now();
    }

    /**
     * @param  Collection<int, FormBuilderQuestion>  $questions
     * @param  array<int, string>  $savedAnswers
     */
    protected function notifyFormSubmissionRecipients(
        Profile $profile,
        string $sessionId,
        Collection $questions,
        array $savedAnswers,
        array $additionalRecipients = [],
        array $uploadedFilePaths = [],
    ): void {
        $formId = (int) ($profile->form_id ?: 0);

        if ($formId <= 0 && $savedAnswers === []) {
            return;
        }

        $recipients = collect();

        if ($formId > 0) {
            $recipients = FormBuilderRecipient::query()
                ->where('form_id', $formId)
                ->pluck('recipient_email');
        }

        // Legacy type-24 "Add recipient" emails (already extracted from the raw answers).
        foreach ($additionalRecipients as $extra) {
            $recipients->push($extra);
        }

        $recipients = $recipients->map(fn (string $email): string => strtolower(trim($email)))
            ->filter(fn (string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        if ($recipients->isEmpty()) {
            return;
        }

        // Legacy: subject is the form's email tag alone, else a default profile-number line.
        $emailTag = trim((string) ($profile->form_email_tag ?? ''));
        $subject = $emailTag !== '' ? $emailTag : 'User response for profile No. '.$profile->id;

        // Prefer option rows when resolving choice labels (avoids N+1 + raw ::: text).
        $questions->each(function ($question): void {
            if ($question instanceof FormBuilderQuestion) {
                $question->loadMissing('options');
            }
        });

        // Build readable rows (clean labels, structured ::: answers) for the email —
        // including the display Text/Heading blocks so the email mirrors the print/PDF.
        $rows = \App\Support\FormSubmissionPresenter::rows($questions, $savedAnswers, includeDisplayText: true);

        // Use the profile's own company logo in the email header when it has one; otherwise the
        // layout falls back to the Mavira Health logo.
        $logoName = trim((string) optional($profile->logos->first())->logo_name);
        $profileLogo = $logoName !== '' ? \App\Support\PublicMediaPath::url($logoName) : null;

        $html = view('emails.form-submission', [
            'profile' => $profile,
            'profileName' => trim((string) ($profile->code_profile_name ?: $profile->name)),
            'submittedAt' => $this->savedSubmissionTime($sessionId)->format('d/m/Y H:i'),
            'sessionId' => $sessionId,
            'rows' => $rows,
            'profileLogo' => $profileLogo,
        ])->render();

        $attachPdf = (int) ($profile->form_submission_format ?? 0) === 1;
        $pdfContent = $attachPdf ? $this->buildFormSubmissionPdf($profile, $sessionId, $questions, $savedAnswers) : null;

        // Legacy attaches the submitted photos/documents (Upload Button + SWMS photos)
        // to the recipient email so they open directly, not as links. Signatures are not
        // among them: they are drawn in the body, and a customer seeing "sig_….png" in the
        // attachment strip read it as the form leaking files.
        $attachments = [];
        foreach ($uploadedFilePaths as $path) {
            $path = (string) $path;
            if ($path === '' || ! Storage::disk('public')->exists($path)) {
                continue;
            }
            // Photos are drawn in the body (below) - the customer asked for no image
            // attachments. Documents (PDF, Word, ...) still travel as attachments.
            if (preg_match('/\.(png|jpe?g|gif|webp|bmp)$/i', $path)) {
                continue;
            }
            $attachments[] = [
                'path' => Storage::disk('public')->path($path),
                'name' => basename($path),
            ];
        }

        // Signatures and submitted photos are embedded inline (CID): mail clients block
        // data: images and often hide remote ones until "download pictures", and these are
        // the pictures a recipient has to see. Inline parts are not offered as downloads,
        // so the customer gets them in the body and no image attachments. The logo stays a
        // plain URL like legacy - it is decoration, and a broken one costs nothing.
        $embeddableImages = [];
        preg_match_all('/<img\b[^>]*>/i', $html, $imgTags);
        foreach (array_unique($imgTags[0] ?? []) as $imgTag) {
            if (! preg_match('/\bsrc="([^"]+)"/i', $imgTag, $srcMatch)
                || preg_match('/\balt="logo"/i', $imgTag)) {
                continue;
            }
            $imgSrc = $srcMatch[1];
            $localPath = $this->localPathForImageSrc((string) $imgSrc);
            if ($localPath !== null) {
                $embeddableImages[(string) $imgSrc] = $localPath;
            }
        }

        foreach ($recipients as $email) {
            try {
                Mail::send([], [], function ($message) use ($html, $embeddableImages, $email, $subject, $pdfContent, $attachments): void {
                    $body = $html;
                    foreach ($embeddableImages as $src => $path) {
                        $cid = $message->embed($path);
                        $body = str_replace('src="'.$src.'"', 'src="'.$cid.'"', $body);
                    }

                    $message->to($email)->subject($subject)->html($body);

                    if ($pdfContent !== null) {
                        $message->attachData($pdfContent, 'form-submission.pdf', ['mime' => 'application/pdf']);
                    }

                    foreach ($attachments as $attachment) {
                        $message->attach($attachment['path'], ['as' => $attachment['name']]);
                    }
                });
            } catch (\Throwable $exception) {
                Log::warning('Form submission email failed', [
                    'profile_id' => $profile->id,
                    'email' => $email,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }

    /**
     * Resolve an <img src> from the submission email to a local file we can CID-embed:
     * /storage/… (public disk) and /images/… (public folder) URLs of THIS app only.
     */
    protected function localPathForImageSrc(string $src): ?string
    {
        if (str_starts_with($src, 'data:') || str_starts_with($src, 'cid:')) {
            return null;
        }

        $path = (string) (parse_url($src, PHP_URL_PATH) ?? '');
        $path = rawurldecode($path);

        if ($path === '' || str_contains($path, '..')) {
            return null;
        }

        if (str_starts_with($path, '/storage/')) {
            $rel = substr($path, strlen('/storage/'));
            if (Storage::disk('public')->exists($rel)) {
                return Storage::disk('public')->path($rel);
            }
        }

        if (str_starts_with($path, '/images/')) {
            $abs = public_path(ltrim($path, '/'));
            if (is_file($abs)) {
                return $abs;
            }
        }

        return null;
    }

    /**
     * @param  Collection<int, FormBuilderQuestion>  $questions
     * @param  array<int, string>  $savedAnswers
     */
    protected function buildFormSubmissionPdf(
        Profile $profile,
        string $sessionId,
        Collection $questions,
        array $savedAnswers,
    ): ?string {
        try {
            // Render through the SAME template + fonts as the portal "Download" /
            // "Download All" PDFs so every submission PDF looks identical.
            $pdf = new \TCPDF;
            $pdf->SetCreator('Mavira Health');
            $pdf->SetAuthor((string) $profile->name);
            $pdf->SetTitle('Form submission — '.$profile->name);
            $pdf->setPrintHeader(false);
            $pdf->setPrintFooter(false);
            $pdf->SetMargins(14, 12, 14);
            $pdf->SetAutoPageBreak(true, 12);
            $pdf->SetFont('helvetica', '', 10);
            $pdf->AddPage();

            // Company logo as a base64 data URI (shared resolver, Mavira Health logo fallback) —
            // identical to the portal Download / Download All PDFs.
            $logoUrl = \App\Filament\Portal\Pages\FormSubmissions::profilePdfLogoSrc($profile);

            $rows = [];
            foreach (\App\Support\FormSubmissionPresenter::rows($questions, $savedAnswers, includeDisplayText: true) as $presented) {
                $html = \App\Support\FormSubmissionPresenter::answerPdfHtml($presented);
                if (trim(strip_tags($html)) === '' && ! str_contains($html, '<img')) {
                    $html = '&nbsp;';
                }

                $rows[] = ['label' => $presented['label'], 'kind' => $presented['kind'], 'html' => $html];
            }

            $html = view('filament.portal.pages.form-submissions-pdf', [
                'profile' => $profile,
                'profileName' => trim((string) ($profile->code_profile_name ?: ($profile->name ?: $profile->form_title))),
                'logoUrl' => $logoUrl,
                'sessions' => [[
                    'sessionId' => $sessionId,
                    'submittedAt' => $this->savedSubmissionTime($sessionId)->format('d M Y H:i'),
                    'rows' => $rows,
                ]],
                'generatedAt' => now()->format('d M Y H:i'),
            ])->render();

            $pdf->writeHTML($html, true, false, true, false, '');

            return $pdf->Output('', 'S');
        } catch (\Throwable $exception) {
            Log::warning('Form submission PDF generation failed', [
                'profile_id' => $profile->id,
                'error' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Resolve a stored media name (logo/upload) to an absolute local file path for
     * TCPDF, covering the public disk and legacy public/ locations.
     */
    protected function resolveLocalMediaPath(string $name): ?string
    {
        $name = trim($name);

        if ($name === '') {
            return null;
        }

        if (is_file($name)) {
            return $name;
        }

        try {
            if (Storage::disk('public')->exists($name)) {
                return Storage::disk('public')->path($name);
            }
        } catch (\Throwable) {
            // fall through to path guesses
        }

        $relative = ltrim(preg_replace('#^storage/#', '', $name), '/');

        foreach ([public_path($name), public_path('storage/'.$relative), storage_path('app/public/'.$relative)] as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    protected function recordScanHit(Request $request, Profile $profile): ?int
    {
        if (! Schema::hasTable('ana_item_analytics')) {
            return null;
        }

        $rawUa = (string) $request->userAgent();

        // Legacy is_bot(): skip crawlers / link-preview bots so they don't inflate scans.
        if ($this->isBot($rawUa)) {
            return null;
        }

        $ua = strtolower($rawUa);
        [$platformId, $deviceId, $scanTypeDefault] = $this->resolveScanPlatformDevice($ua);
        [$browserId, $browserVersion] = $this->resolveScanBrowser($ua, $rawUa);

        $scanType = strtolower((string) $request->query('scan_type', $scanTypeDefault)) === 'gps' ? 'gps' : 'ip';
        $lat = (string) $request->query('latitude', '');
        $lng = (string) $request->query('longitude', '');

        // Resolve country/region/city from the visitor IP at scan time so every scan saves
        // geolocation directly — the client-side recordScanGeo() ping is unreliable on
        // mobile (it never fires unless the browser reports GPS), which left country blank.
        // Cached per-IP for 7 days, private/reserved IPs skip the lookup, 3s timeout.
        $geo = app(\App\Services\IpGeolocationService::class)->locate((string) ($request->ip() ?? ''));

        try {
            $row = AnaItemAnalytics::query()->create([
                'event_id' => 'LARAVEL-'.(string) $profile->id.'-'.Str::uuid(),
                'id_item' => (string) $profile->id,
                'country_code' => $geo['country_code'] ?? null,
                'country_name' => $geo['country_name'] ?? null,
                'region_name' => $geo['region_name'] ?? null,
                'city_name' => $geo['city_name'] ?? null,
                'zipcode' => $geo['zipcode'] ?? null,
                'latitude' => $lat !== '' ? $lat : ($geo['latitude'] ?? null),
                'longitude' => $lng !== '' ? $lng : ($geo['longitude'] ?? null),
                'ip_add' => (string) ($request->ip() ?? ''),
                'timezone' => $geo['timezone'] ?? null,
                'id_browser' => (string) $browserId,
                'browser_version' => $browserVersion,
                'id_platform' => $platformId,
                'id_device' => $deviceId,
                'scan_type' => $scanType,
                'screen_size' => (string) $request->query('screensize', ''),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return (int) $row->getKey();
        } catch (\Throwable $exception) {
            Log::warning('Failed to record local scan hit', [
                'profile_id' => $profile->id,
                'message' => $exception->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Client geolocation ping — attaches GPS + IP-derived country/region/city to the scan row
     * created on page load. Fire-and-forget; never fails the visitor's experience.
     */
    public function recordScanGeo(Request $request, string $clientUrl, int $profileId): \Illuminate\Http\Response
    {
        $validated = $request->validate([
            'scan_hit_id' => ['required', 'integer'],
            'lat' => ['nullable', 'string', 'max:32'],
            'lng' => ['nullable', 'string', 'max:32'],
            'screensize' => ['nullable', 'string', 'max:32'],
        ]);

        if (! Schema::hasTable('ana_item_analytics')) {
            return response('OK');
        }

        $row = AnaItemAnalytics::query()
            ->where('id', (int) $validated['scan_hit_id'])
            ->where('id_item', (string) $profileId)
            ->first();

        if (! $row) {
            return response('OK');
        }

        $lat = trim((string) ($validated['lat'] ?? ''));
        $lng = trim((string) ($validated['lng'] ?? ''));
        $hasGps = $lat !== '' && $lng !== '';

        $geoService = app(\App\Services\IpGeolocationService::class);
        // IP geo is only the approximate fallback (ISP / mobile-carrier gateway). When the
        // browser reports real GPS coordinates, reverse-geocode them for the visitor's
        // ACTUAL country/state/city and prefer those; use the IP value only to fill gaps.
        $geo = $geoService->locate((string) ($request->ip() ?? ''));
        if ($hasGps) {
            $gps = $geoService->reverseLocate($lat, $lng);
            foreach ($geo as $geoKey => $geoVal) {
                if (filled($gps[$geoKey] ?? null)) {
                    $geo[$geoKey] = $gps[$geoKey];
                }
            }
        }

        $update = ['scan_type' => $hasGps ? 'gps' : ($row->scan_type ?: 'ip')];

        if (filled($validated['screensize'] ?? null)) {
            $update['screen_size'] = $validated['screensize'];
        }

        foreach (['country_code', 'country_name', 'region_name', 'city_name', 'zipcode', 'timezone'] as $key) {
            if (filled($geo[$key] ?? null)) {
                $update[$key] = $geo[$key];
            }
        }

        if ($hasGps) {
            $update['latitude'] = $lat;
            $update['longitude'] = $lng;
        } elseif (filled($geo['latitude'] ?? null)) {
            $update['latitude'] = $geo['latitude'];
            $update['longitude'] = $geo['longitude'];
        }

        try {
            $row->forceFill($update)->save();
        } catch (\Throwable $exception) {
            Log::warning('Failed to attach scan geolocation', [
                'scan_hit_id' => $row->getKey(),
                'message' => $exception->getMessage(),
            ]);
        }

        return response('OK');
    }

    protected function isBot(string $ua): bool
    {
        $ua = trim($ua);

        if ($ua === '') {
            return true;
        }

        return (bool) preg_match(
            '/bot|crawl|spider|slurp|mediapartners|facebookexternalhit|facebot|whatsapp|telegram|preview|monitor|curl|wget|headless|python|axios|okhttp|java\/|semrush|ahrefs|bingpreview|embedly|discord|skype|linkedinbot|pinterest|google(?:bot| favicon)|yandex|baidu|duckduck|applebot/i',
            $ua,
        );
    }

    /**
     * Legacy match_data.php browser IDs (ana_browsers):
     * 1 Firefox, 2 Safari, 3 IE, 4 Chrome, 5 Opera, 6 Netscape.
     *
     * @return array{0: int, 1: string}
     */
    protected function resolveScanBrowser(string $uaLower, string $uaRaw): array
    {
        $version = '';

        if (str_contains($uaLower, 'edg/') || str_contains($uaLower, 'edge/')) {
            if (preg_match('/(?:edg|edge)\/([\d.]+)/i', $uaRaw, $m)) {
                $version = $m[1];
            }

            return [4, $version]; // closest legacy bucket = Chrome
        }

        if (str_contains($uaLower, 'opr/') || str_contains($uaLower, 'opera')) {
            if (preg_match('/(?:opr|opera)\/([\d.]+)/i', $uaRaw, $m)) {
                $version = $m[1];
            }

            return [5, $version];
        }

        if (str_contains($uaLower, 'firefox/')) {
            if (preg_match('/firefox\/([\d.]+)/i', $uaRaw, $m)) {
                $version = $m[1];
            }

            return [1, $version];
        }

        if (str_contains($uaLower, 'chrome/') && ! str_contains($uaLower, 'chromium')) {
            if (preg_match('/chrome\/([\d.]+)/i', $uaRaw, $m)) {
                $version = $m[1];
            }

            return [4, $version];
        }

        if (str_contains($uaLower, 'safari/') && ! str_contains($uaLower, 'chrome') && ! str_contains($uaLower, 'chromium')) {
            if (preg_match('/version\/([\d.]+)/i', $uaRaw, $m)) {
                $version = $m[1];
            }

            return [2, $version];
        }

        if (str_contains($uaLower, 'msie') || str_contains($uaLower, 'trident/')) {
            if (preg_match('/(?:msie |rv:)([\d.]+)/i', $uaRaw, $m)) {
                $version = $m[1];
            }

            return [3, $version];
        }

        if (str_contains($uaLower, 'netscape')) {
            return [6, $version];
        }

        return [4, $version]; // default Chrome (most common modern UA)
    }

    /**
     * Legacy match_data.php platform/device mapping:
     * platforms: 1 Desktop, 2 Mobile, 3 Tablet
     * devices: 3 iphone, 4 Windows, 7 blackberry, 8 ipad, 9 android, 11 Linux, 12 Mac
     *
     * @return array{0: int, 1: int, 2: string}
     */
    protected function resolveScanPlatformDevice(string $uaLower): array
    {
        $isIpad = str_contains($uaLower, 'ipad')
            || (str_contains($uaLower, 'macintosh') && str_contains($uaLower, 'mobile'));
        $isIphone = str_contains($uaLower, 'iphone') || str_contains($uaLower, 'ipod');
        $isAndroid = str_contains($uaLower, 'android');
        $isTablet = $isIpad
            || ($isAndroid && ! str_contains($uaLower, 'mobile'))
            || str_contains($uaLower, 'tablet');

        if ($isIpad) {
            return [3, 8, 'gps']; // Tablet / iPad
        }

        if ($isTablet && $isAndroid) {
            return [3, 9, 'gps']; // Tablet / Android
        }

        if ($isIphone) {
            return [2, 3, 'gps']; // Mobile / iPhone
        }

        if ($isAndroid) {
            return [2, 9, 'gps']; // Mobile / Android
        }

        if (str_contains($uaLower, 'blackberry')) {
            return [2, 7, 'gps']; // Mobile / Blackberry
        }

        if (str_contains($uaLower, 'mac os') || str_contains($uaLower, 'macintosh')) {
            return [1, 12, 'ip']; // Desktop / Mac
        }

        if (str_contains($uaLower, 'linux')) {
            return [1, 11, 'ip']; // Desktop / Linux
        }

        // Windows / unknown desktop
        return [1, 4, 'ip'];
    }
}
