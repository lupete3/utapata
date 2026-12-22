<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\Business;
use App\Models\Setting;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Réglages de contact du site public, réservés aux administrateurs.
 *
 * @property-read Schema $form
 */
class ContactSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $navigationLabel = 'Contact WhatsApp';

    protected static ?string $title = 'Contact WhatsApp';

    protected static ?string $slug = 'contact-whatsapp';

    protected static ?int $navigationSort = 100;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->role === UserRole::Admin;
    }

    public function mount(): void
    {
        $this->form->fill([Setting::SUPPORT_WHATSAPP => Setting::supportWhatsapp()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Avis et plaintes')
                    ->description('Le bouton WhatsApp du site ouvre une discussion avec ce numéro.')
                    ->schema([
                        TextInput::make(Setting::SUPPORT_WHATSAPP)
                            ->label('Numéro WhatsApp')
                            ->tel()
                            ->telRegex('/^[\d\s+().-]+$/')
                            ->maxLength(32)
                            ->placeholder('243 …')
                            ->helperText('Avec l’indicatif du pays (243…) ou au format local (09…). Laissez vide pour masquer le bouton.')
                            ->rule(static fn (): Closure => static function (string $attribute, mixed $value, Closure $fail): void {
                                if (! preg_match('/^[1-9]\d{9,14}$/', (string) self::normalizeNumber($value))) {
                                    $fail('Ce numéro n’est pas complet. Exemple : 243 990 000 000.');
                                }
                            }),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')
                                ->label('Enregistrer')
                                ->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $number = self::normalizeNumber($this->form->getState()[Setting::SUPPORT_WHATSAPP] ?? null);

        Setting::query()->updateOrCreate(['key' => Setting::SUPPORT_WHATSAPP], ['value' => $number]);

        $this->form->fill([Setting::SUPPORT_WHATSAPP => $number]);

        Notification::make()
            ->success()
            ->title($number === null ? 'Bouton WhatsApp masqué' : 'Numéro WhatsApp enregistré')
            ->send();
    }

    /**
     * Numéro international sans espaces ; accepte aussi « +243… », « 00243… » et « 09… ».
     */
    private static function normalizeNumber(?string $number): ?string
    {
        $digits = preg_replace('/\D/', '', (string) $number) ?? '';

        return Business::internationalNumber(preg_replace('/^00/', '', $digits));
    }
}
