<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Site content & settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Site content & settings';

    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(Setting::allValues());
    }

    public function form(Schema $schema): Schema
    {
        $img = fn (string $name, string $label) => FileUpload::make($name)->label($label)
            ->image()->disk('public')->directory('site')->visibility('public')
            ->imageEditor()->maxSize(8192);

        return $schema
            ->statePath('data')
            ->components([
                Tabs::make('Settings')->persistTabInQueryString()->tabs([
                    Tab::make('Business details')->icon(Heroicon::OutlinedBuildingStorefront)->schema([
                        Section::make('Contact')->columns(2)->schema([
                            TextInput::make('business.name')->label('Business name')->required(),
                            TextInput::make('business.company_number')->label('Company number'),
                            TextInput::make('business.phone')->label('Phone number')->tel(),
                            TextInput::make('business.email')->label('Email address')->email()
                                ->helperText('Shown on the website for enquiries.'),
                            TextInput::make('business.facebook_url')->label('Facebook page link')->url(),
                            TextInput::make('business.instagram_url')->label('Instagram link')->url(),
                        ]),
                        Section::make('Address')->columns(2)->schema([
                            TextInput::make('business.address_line_1')->label('Address line 1'),
                            TextInput::make('business.address_line_2')->label('Address line 2'),
                            TextInput::make('business.town')->label('Town'),
                            TextInput::make('business.county')->label('County'),
                            TextInput::make('business.postcode')->label('Postcode'),
                            TextInput::make('business.maps_link')->label('Google Maps link (for "Get directions")')->url(),
                            Textarea::make('business.maps_embed_url')->label('Google Maps embed URL')
                                ->helperText('In Google Maps: Share → Embed a map → copy just the link inside src="…"')
                                ->columnSpanFull()->rows(2),
                        ]),
                        Section::make('Opening hours')->schema([
                            Repeater::make('business.opening_hours')->hiddenLabel()
                                ->schema([
                                    TextInput::make('days')->label('Days')->required(),
                                    TextInput::make('hours')->label('Hours')->placeholder('9am – 5:30pm'),
                                ])->columns(2)->reorderable()->addActionLabel('Add row')->defaultItems(0),
                            TextInput::make('business.hours_summary')->label('Short version for the top bar')
                                ->placeholder('Mon–Fri 9–5:30 · Sat 9–4'),
                            TextInput::make('business.viewing_note')->label('Note under opening hours'),
                        ]),
                        Section::make('Emails')->columns(2)->schema([
                            TextInput::make('notifications.email')->label('Send new enquiries to')->email()
                                ->helperText('Every form on the website is emailed here. Leave blank to use the business email above.'),
                            TextInput::make('notifications.copy_to')->label('Also send a copy to')
                                ->helperText('Optional. Separate several addresses with commas.'),
                            Toggle::make('notifications.auto_reply')->label('Email customers a confirmation when they send a form')
                                ->helperText('Customers who leave an email address get a branded "we\'ve got your enquiry" email.')
                                ->columnSpanFull(),
                            Textarea::make('notifications.auto_reply_note')->label('Extra line in the confirmation email (optional)')
                                ->placeholder('e.g. We\'re closed on bank holidays, so replies may take a little longer.')
                                ->rows(2)->columnSpanFull(),
                        ]),
                    ]),

                    Tab::make('Home page')->icon(Heroicon::OutlinedHome)->schema([
                        Section::make('Hero (top of the page)')->columns(2)->schema([
                            TextInput::make('home.hero_eyebrow')->label('Small line above the heading')->columnSpanFull(),
                            TextInput::make('home.hero_heading')->label('Heading (white)'),
                            TextInput::make('home.hero_heading_highlight')->label('Heading (gold)'),
                            Textarea::make('home.hero_text')->label('Intro text')->rows(3)->columnSpanFull(),
                            $img('home.hero_image', 'Showroom photo (full width, landscape)')->columnSpanFull()
                                ->helperText('Best at least 2400px wide.'),
                        ]),
                        Section::make('"Why Keystone" section')->schema([
                            TextInput::make('home.why_heading')->label('Heading'),
                            Textarea::make('home.why_text')->label('Text')->rows(4),
                            $img('home.why_image', 'Photo (you / the workshop)'),
                            Repeater::make('home.stats')->label('Highlights')->schema([
                                TextInput::make('value')->label('Big text')->required()->maxLength(6),
                                TextInput::make('label')->label('Label')->required(),
                            ])->columns(2)->maxItems(4)->reorderable(),
                        ]),
                        Section::make('"Recently sold" slideshow')->columns(2)->schema([
                            Toggle::make('home.sold_show')->label('Show recently sold cars on the home page')
                                ->helperText('Cars you mark as Sold appear here with a SOLD badge. To hide one, change its status to Draft.')
                                ->columnSpanFull(),
                            TextInput::make('home.sold_limit')->label('How many to show')->numeric()->minValue(1)->maxValue(24),
                        ]),
                    ]),

                    Tab::make('About page')->icon(Heroicon::OutlinedUser)->schema([
                        Section::make()->columns(2)->schema([
                            TextInput::make('about.heading')->label('Heading (white)'),
                            TextInput::make('about.heading_highlight')->label('Heading (gold)'),
                            TextInput::make('about.subheading')->label('Sub-heading')->columnSpanFull(),
                            RichEditor::make('about.body')->label('Main text')->columnSpanFull()
                                ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'h3', 'undo', 'redo']),
                            $img('about.image', 'Photo')->columnSpanFull(),
                            TextInput::make('about.location_heading')->label('Location heading'),
                            Textarea::make('about.location_text')->label('Location text')->rows(2),
                        ]),
                    ]),

                    Tab::make('Sell / part ex')->icon(Heroicon::OutlinedBanknotes)->schema([
                        Section::make()->columns(2)->schema([
                            TextInput::make('sell.heading')->label('Heading (white)'),
                            TextInput::make('sell.heading_highlight')->label('Heading (gold)'),
                            Textarea::make('sell.text')->label('Intro text')->rows(3)->columnSpanFull(),
                            TagsInput::make('sell.points')->label('Tick-list points')->columnSpanFull()
                                ->helperText('Press Enter after each point.'),
                        ]),
                    ]),

                    Tab::make('Warranty')->icon(Heroicon::OutlinedShieldCheck)->schema([
                        Section::make()->schema([
                            Grid::make(3)->schema([
                                TextInput::make('warranty.months')->label('Months of warranty')->numeric()->minValue(1)->maxValue(60)->required(),
                            ]),
                            Textarea::make('warranty.intro')->label('Intro text')->rows(3),
                            Grid::make(2)->schema([
                                TagsInput::make('warranty.covered')->label('What\'s covered'),
                                TagsInput::make('warranty.not_covered')->label('What\'s not covered'),
                            ]),
                            Textarea::make('warranty.small_print')->label('Small print (claim limit, provider, etc.)')->rows(2),
                            Repeater::make('warranty.steps')->label('How to claim')->schema([
                                TextInput::make('title')->required(),
                                Textarea::make('text')->rows(2)->required(),
                            ])->columns(2)->maxItems(4)->reorderable(),
                        ]),
                    ]),

                    Tab::make('SEO & sharing')->icon(Heroicon::OutlinedMagnifyingGlass)->schema([
                        Section::make()->schema([
                            TextInput::make('seo.title')->label('Google title (home page)')->maxLength(70),
                            Textarea::make('seo.description')->label('Google description')->rows(2)->maxLength(170),
                            $img('seo.og_image', 'Image shown when the site is shared on Facebook / WhatsApp (1200 × 630)'),
                        ]),
                    ]),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save changes')->submit('save')->keyBindings(['mod+s']),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        $state = $this->form->getState();
        Setting::saveGroups(array_intersect_key($state, Setting::defaults()));

        Notification::make()->title('Saved — the website is updated')->success()->send();
    }
}
