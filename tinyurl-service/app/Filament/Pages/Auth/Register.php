<?php

namespace App\Filament\Pages\Auth;

use App\Models\Client;
use Filament\Auth\Pages\Register as BaseRegister;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use SensitiveParameter;

/**
 * Signing up creates the user's own client account, so each sign-up works with its own links
 * and API key. ScanLink is one such client.
 */
class Register extends BaseRegister
{
    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('client_name')
                    ->label('Company or application name')
                    ->required()
                    ->maxLength(255),
                $this->getNameFormComponent(),
                $this->getEmailFormComponent(),
                $this->getPasswordFormComponent(),
                $this->getPasswordConfirmationFormComponent(),
            ]);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    protected function handleRegistration(#[SensitiveParameter] array $data): Model
    {
        return DB::transaction(function () use ($data): Model {
            $client = Client::query()->create(['name' => $data['client_name']]);

            unset($data['client_name']);

            return $this->getUserModel()::create([...$data, 'client_id' => $client->id]);
        });
    }
}
