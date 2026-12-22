<?php

namespace App\Services;

use App\Exceptions\DashboardBannerException;
use App\Models\DashboardBanner;
use App\Models\DashboardBannerTarget;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class DashboardBannerService
{
    public const TEMPLATE_INVITATION = 'invitation';

    public const TEMPLATE_SYSTEM_UPDATE = 'system_update';

    public const TEMPLATE_ANNOUNCEMENT = 'announcement';

    /**
     * Slug template Quote/Motivasi. Jangan memakai slug "quote" lama
     * agar data lama dan template baru tidak tertukar.
     */
    public const TEMPLATE_QUOTE_MOTIVATION = 'quote_motivation';

    public const TEMPLATE_QUOTE_TWO = 'quote_2';

    public const TEMPLATES = [
        self::TEMPLATE_INVITATION,
        self::TEMPLATE_SYSTEM_UPDATE,
        self::TEMPLATE_ANNOUNCEMENT,
        self::TEMPLATE_QUOTE_MOTIVATION,
        self::TEMPLATE_QUOTE_TWO,
    ];

    public const STRUCTURED_TEMPLATES = [
        self::TEMPLATE_INVITATION,
        self::TEMPLATE_SYSTEM_UPDATE,
        self::TEMPLATE_ANNOUNCEMENT,
        self::TEMPLATE_QUOTE_MOTIVATION,
        self::TEMPLATE_QUOTE_TWO,
    ];

    public const SYSTEM_UPDATE_LABELS = [
        'Update Sistem',
        'Fitur Baru',
        'Perbaikan',
        'Peningkatan',
    ];

    public const SYSTEM_UPDATE_PALETTES = [
        'white' => [
            'label' => 'Putih',
            'start' => '#FAFAFA',
            'end' => '#E5E7EB',
        ],
        'black' => [
            'label' => 'Hitam',
            'start' => '#1A0C13',
            'end' => '#3B2631',
        ],
        'blue' => [
            'label' => 'Biru Teknologi',
            'start' => '#0B2A5B',
            'end' => '#1D4ED8',
        ],
        'purple' => [
            'label' => 'Ungu Modern',
            'start' => '#3B0764',
            'end' => '#7E22CE',
        ],
        'teal' => [
            'label' => 'Toska Digital',
            'start' => '#134E4A',
            'end' => '#0F766E',
        ],
    ];

    /**
     * Kombinasi warna SVG untuk System Update Layout 2.
     *
     * @var array<string, array<string, array<string, string>>>
     */
    public const SYSTEM_UPDATE_LAYOUT_TWO_WAVES = [
        'white' => [
            'base' => [
                'start' => '#FAFAFA',
                'middle' => '#F8FAFC',
                'end' => '#E2E8F0',
            ],
            'wave' => [
                'start' => '#F1F5F9',
                'middle' => '#E2E8F0',
                'late' => '#CBD5E1',
                'end' => '#BFDBFE',
            ],
            'blob' => [
                'start' => '#CBD5E1',
                'middle' => '#94A3B8',
                'end' => '#E2E8F0',
            ],
        ],
        'black' => [
            'base' => [
                'start' => '#1A0C13',
                'middle' => '#2A111D',
                'end' => '#3B2631',
            ],
            'wave' => [
                'start' => '#25101A',
                'middle' => '#321522',
                'late' => '#3B1929',
                'end' => '#4A2035',
            ],
            'blob' => [
                'start' => '#10070D',
                'middle' => '#1A0C13',
                'end' => '#2D1521',
            ],
        ],
        'blue' => [
            'base' => [
                'start' => '#2360FF',
                'middle' => '#1852F2',
                'end' => '#1340D6',
            ],
            'wave' => [
                'start' => '#1E54EB',
                'middle' => '#1B4FA8',
                'late' => '#1749A5',
                'end' => '#123B88',
            ],
            'blob' => [
                'start' => '#0929B5',
                'middle' => '#0D33CC',
                'end' => '#1647E8',
            ],
        ],
        'purple' => [
            'base' => [
                'start' => '#3B0764',
                'middle' => '#581C87',
                'end' => '#4C1D95',
            ],
            'wave' => [
                'start' => '#4C1D95',
                'middle' => '#3B1680',
                'late' => '#32106F',
                'end' => '#2B0B5A',
            ],
            'blob' => [
                'start' => '#240046',
                'middle' => '#3B0764',
                'end' => '#4C1D95',
            ],
        ],
        'teal' => [
            'base' => [
                'start' => '#134E4A',
                'middle' => '#0F766E',
                'end' => '#115E59',
            ],
            'wave' => [
                'start' => '#0F766E',
                'middle' => '#0D6B63',
                'late' => '#0B5F58',
                'end' => '#084C48',
            ],
            'blob' => [
                'start' => '#042F2E',
                'middle' => '#064E3B',
                'end' => '#0F766E',
            ],
        ],
    ];

    /**
     * Palet lama tetap dikenali agar banner yang sudah tersimpan
     * tidak berubah warna ketika dibuka atau disimpan ulang.
     *
     * @var array<string, array{label: string, start: string, end: string}>
     */
    public const SYSTEM_UPDATE_LEGACY_PALETTES = [
        'green' => [
            'label' => 'Hijau Sistem (lama)',
            'start' => '#052E16',
            'end' => '#166534',
        ],
        'orange' => [
            'label' => 'Oranye Informasi (lama)',
            'start' => '#431407',
            'end' => '#9A3412',
        ],
    ];

    public const SYSTEM_UPDATE_LAYOUT_TWO_LEGACY_WAVES = [
        'green' => [
            'base' => [
                'start' => '#052E16',
                'middle' => '#064E3B',
                'end' => '#166534',
            ],
            'wave' => [
                'start' => '#064E3B',
                'middle' => '#065F46',
                'late' => '#047857',
                'end' => '#166534',
            ],
            'blob' => [
                'start' => '#022C22',
                'middle' => '#064E3B',
                'end' => '#065F46',
            ],
        ],
        'orange' => [
            'base' => [
                'start' => '#431407',
                'middle' => '#7C2D12',
                'end' => '#9A3412',
            ],
            'wave' => [
                'start' => '#7C2D12',
                'middle' => '#9A3412',
                'late' => '#B45309',
                'end' => '#92400E',
            ],
            'blob' => [
                'start' => '#2A0D05',
                'middle' => '#7C2D12',
                'end' => '#9A3412',
            ],
        ],
    ];

    public const SYSTEM_UPDATE_ALL_PALETTES = self::SYSTEM_UPDATE_PALETTES
        + self::SYSTEM_UPDATE_LEGACY_PALETTES;

    public const SYSTEM_UPDATE_DEFAULT_PALETTE = 'white';

    public const BUTTON_ACTIONS = [
        'url',
        'attachments',
    ];

    public const ANNOUNCEMENT_DEFAULT_GRADIENT = 'white';

    public const ANNOUNCEMENT_DEFAULT_LABEL = 'PENGUMUMAN';

    /**
     * Preset gradasi Pengumuman. Semua preset mempertahankan karakter
     * ungu-biru pada desain referensi dan lolos kontras teks putih.
     *
     * @var array<string, array{label: string, start: string, end: string}>
     */
    public const ANNOUNCEMENT_GRADIENTS = [
        'white' => [
            'label' => 'Putih',
            'start' => '#FAFAFA',
            'end' => '#FAFAFA',
        ],
        'black' => [
            'label' => 'Hitam',
            'start' => '#1A0C13',
            'end' => '#1A0C13',
        ],
        'indigo_sky' => [
            'label' => 'Indigo Langit',
            'start' => '#312E81',
            'end' => '#0369A1',
        ],
        'blue_violet' => [
            'label' => 'Biru Violet',
            'start' => '#1E3A8A',
            'end' => '#6D28D9',
        ],
        'magenta_violet' => [
            'label' => 'Magenta Violet',
            'start' => '#701A75',
            'end' => '#4338CA',
        ],
    ];

    /**
     * Pilihan warna khusus garis ornamen pita Pengumuman Layout 2.
     * Tidak mengubah background maupun warna teks.
     *
     * @var array<string, array{label: string, color: string}>
     */
    public const ANNOUNCEMENT_LAYOUT_TWO_LINE_COLORS = [
        'gray' => [
            'label' => 'Abu-abu',
            'color' => '#f2f4f7',
        ],
        'blue' => [
            'label' => 'Biru',
            'color' => '#BFDBFE',
        ],
        'purple' => [
            'label' => 'Ungu',
            'color' => '#DDD6FE',
        ],
        'teal' => [
            'label' => 'Toska',
            'color' => '#99F6E4',
        ],
        'gold' => [
            'label' => 'Emas',
            'color' => '#FDE68A',
        ],
    ];

    /**
     * Warna lama tetap dikenali untuk banner yang sudah tersimpan,
     * tetapi tidak ditampilkan sebagai pilihan warna baru.
     *
     * @var array<string, array{label: string, color: string}>
     */
    public const ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS = [
        'indigo' => [
            'label' => 'Indigo',
            'color' => '#C7D2FE',
        ],
        'magenta' => [
            'label' => 'Magenta',
            'color' => '#F5D0FE',
        ],
    ];

    public const ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR = 'gray';

    /**
     * Preset lama tetap dikenali agar banner yang sudah tersimpan
     * tidak berubah ketika dibuka atau disimpan ulang.
     */
    public const ANNOUNCEMENT_LEGACY_GRADIENTS = [
        'purple_blue' => [
            'label' => 'Ungu Biru (lama)',
            'start' => '#4338CA',
            'end' => '#1D4ED8',
        ],
        'violet_blue' => [
            'label' => 'Violet Biru (lama)',
            'start' => '#5B21B6',
            'end' => '#1E40AF',
        ],
    ];

    public const INVITATION_DEFAULT_GRADIENT = 'layout2_white';

    /**
     * Preset gradasi formal untuk undangan kedinasan.
     *
     * @var array<string, array{label: string, start: string, end: string}>
     */
    public const INVITATION_GRADIENTS = [
        'layout2_white' => [
            'label' => 'Putih',
            'start' => '#FAFAFA',
            'end' => '#FAFAFA',
        ],
        'official_maroon' => [
            'label' => 'Hitam',
            'start' => '#1A0C13',
            'end' => '#1A0C13',
        ],
        'government_blue' => [
            'label' => 'Biru Pemerintahan',
            'start' => '#174EA6',
            'end' => '#2867B2',
        ],
        'institutional_green' => [
            'label' => 'Hijau Institusional',
            'start' => '#087F8C',
            'end' => '#0B766E',
        ],
        'slate_blue' => [
            'label' => 'Biru Slate',
            'start' => '#852D58',
            'end' => '#B33F6D',
        ],
        'layout2_black' => [
            'label' => 'Hitam',
            'start' => '#1A0C13',
            'end' => '#1A0C13',
        ],
    ];

    public const INVITATION_LAYOUT_ONE_GRADIENTS = [
        'layout2_white',
        'official_maroon',
        'government_blue',
        'institutional_green',
        'slate_blue',
    ];

    public const INVITATION_ALL_GRADIENTS = self::INVITATION_GRADIENTS
        + self::INVITATION_LEGACY_GRADIENTS;

    public const INVITATION_LAYOUT_TWO_GRADIENTS = [
        'layout2_white',
        'layout2_black',
    ];

    public const INVITATION_LAYOUT_TWO_DEFAULT_GRADIENT = 'layout2_white';

    /**
     * Preset undangan lama tetap dikenali agar banner yang sudah tersimpan
     * tidak berubah warna ketika dibuka atau disimpan ulang.
     *
     * @var array<string, array{label: string, start: string, end: string}>
     */
    public const INVITATION_LEGACY_GRADIENTS = [
        'classic_gold' => [
            'label' => 'Emas Klasik (lama)',
            'start' => '#925414',
            'end' => '#965F12',
        ],
        'official_maroon_legacy' => [
            'label' => 'Marun Resmi (lama)',
            'start' => '#7F1D1D',
            'end' => '#9A3412',
        ],
    ];

    /**
     * PHP CLI saat ini: upload_max_filesize=2G, post_max_size=2G,
     * max_file_uploads=20, dan Livewire hanya membatasi 5 menit per unggahan.
     * Batas aplikasi dibuat lebih ketat agar tidak menahan unggahan besar tanpa
     * batas: 10 dokumen (setengah max_file_uploads, menyisakan ruang untuk
     * multipart lain) dan 20 MB per dokumen office/PDF.
     *
     * @var array<string, array<int, string>>
     */
    public const ATTACHMENT_MIME_EXTENSIONS = [
        'application/pdf' => ['pdf'],
        'application/msword' => ['doc'],
        'application/x-ole-storage' => ['doc', 'xls'],
        'application/vnd.ms-excel' => ['xls'],
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['docx'],
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['xlsx'],
    ];

    public const MAX_ATTACHMENTS = 10;

    public const MAX_ATTACHMENT_KILOBYTES = 20480;

    /**
     * Media untuk template Quote/Motivasi disimpan sebagai attachment
     * privat yang sama, dibedakan lewat MIME pada record attachment.
     *
     * @var array<string, array<int, string>>
     */
    public const IMAGE_MIME_EXTENSIONS = [
        'image/jpeg' => ['jpg', 'jpeg'],
        'image/png' => ['png'],
        'image/webp' => ['webp'],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    public const AUDIO_MIME_EXTENSIONS = [
        'audio/mpeg' => ['mp3'],
        'audio/wav' => ['wav'],
        'audio/x-wav' => ['wav'],
        'audio/ogg' => ['ogg'],
        'audio/webm' => ['webm'],
        'audio/mp4' => ['m4a', 'mp4'],
    ];

    public const MAX_IMAGE_KILOBYTES = 10240;

    public const MAX_AUDIO_KILOBYTES = 20480;

    public const QUOTE_BACKGROUND_MODES = [
        'color',
        'image',
    ];

    public const QUOTE_TWO_DEFAULT_ACCENT = 'gold';

    public const QUOTE_TWO_BACKGROUND = '#FDFBF5';

    public const QUOTE_TWO_TEXT = '#16283C';

    /**
     * Preset aksen emas untuk template Kutipan 2.
     *
     * @var array<string, array{label: string, value: string}>
     */
    public const QUOTE_TWO_ACCENTS = [
        'gold' => [
            'label' => 'Emas Klasik',
            'value' => '#B9975B',
        ],
        'champagne' => [
            'label' => 'Champagne',
            'value' => '#CBB37A',
        ],
        'bronze' => [
            'label' => 'Perunggu',
            'value' => '#A97142',
        ],
        'antique_gold' => [
            'label' => 'Emas Tua',
            'value' => '#8C7348',
        ],
    ];

    /**
     * @var array<string, array<string, int>>
     */
    private const CONTENT_LIMITS = [
        self::TEMPLATE_INVITATION => [
            'letter_number' => 80,
            'invitation_target' => 120,
            'event_date' => 100,
            'event_time' => 80,
            'location' => 160,
            'organizer' => 160,
        ],
        self::TEMPLATE_SYSTEM_UPDATE => [
            'system_name' => 80,
            'version' => 40,
            'change_category' => 60,
        ],

        self::TEMPLATE_QUOTE_MOTIVATION => [
            'quote_text' => 500,
            'author_name' => 120,
            'author_unit' => 160,
        ],
        self::TEMPLATE_QUOTE_TWO => [
            'quote2_text' => 500,
            'quote2_author_name' => 120,
            'quote2_author_unit' => 160,
        ],
    ];

    private const CHANGE_MANAGER_AUDIENCES = [
        DashboardBannerTarget::AUDIENCE_PEMOHON,
        DashboardBannerTarget::AUDIENCE_CHANGE_MANAGER,
        DashboardBannerTarget::AUDIENCE_APLIKASI,
        DashboardBannerTarget::AUDIENCE_JARINGAN,
        DashboardBannerTarget::AUDIENCE_DATABASE,
    ];

    /**
     * @param  array<int, string>  $requestedAudiences
     * @return array{owner_user_id: int|null, audiences: array<int, string>, is_change_manager: bool}
     */
    private function resolveCreationContext(User $actor, array $requestedAudiences = []): array
    {
        if (! $actor->is_active) {
            throw new DashboardBannerException('Akun tidak aktif tidak dapat mengelola banner.');
        }

        if ($actor->hasAnyRole(['Admin', 'Super Admin'])) {
            throw new DashboardBannerException('Akun ini tidak memiliki akses pengelolaan banner.');
        }

        if (
            ! $actor->hasRole('Change Manager')
            || ! $actor->checkPermissionTo('banner.manage-any')
        ) {
            throw new DashboardBannerException('Anda tidak memiliki izin mengelola banner.');
        }

        if ($requestedAudiences === []) {
            throw new DashboardBannerException('Pilih minimal satu audiens banner.');
        }

        foreach ($requestedAudiences as $audience) {
            if (
                ! is_string($audience)
                || ! in_array($audience, self::CHANGE_MANAGER_AUDIENCES, true)
            ) {
                throw new DashboardBannerException('Terdapat audiens banner yang tidak valid.');
            }
        }

        return [
            'owner_user_id' => null,
            'audiences' => array_values(array_unique($requestedAudiences)),
            'is_change_manager' => true,
        ];
    }

    /**
     * @param  array<int, string>  $requestedAudiences
     * @return array{owner_user_id: int|null, audiences: array<int, string>, is_change_manager: bool}
     */
    private function resolveUpdateContext(
        User $actor,
        DashboardBanner $banner,
        array $requestedAudiences = []
    ): array {
        $preservedAudiences = null;

        // Ambil target yang tersimpan sebelum validasi konteks CM,
        // karena CM tidak mengirim ulang audiens banner personal Tim Rilis.
        if (
            $actor->hasRole('Change Manager')
            && $actor->checkPermissionTo('banner.manage-any')
            && $banner->owner_user_id !== null
        ) {
            $preservedAudiences = $banner->targets()
                ->pluck('audience')
                ->all();

            if (
                $preservedAudiences === []
                || count(array_diff($preservedAudiences, [
                    DashboardBannerTarget::AUDIENCE_APLIKASI,
                    DashboardBannerTarget::AUDIENCE_JARINGAN,
                    DashboardBannerTarget::AUDIENCE_DATABASE,
                ])) > 0
            ) {
                throw new DashboardBannerException('Target banner personal Tim Rilis tidak valid.');
            }
        }

        $context = $this->resolveCreationContext(
            $actor,
            $preservedAudiences ?? $requestedAudiences
        );

        if ($preservedAudiences !== null) {
            $context['audiences'] = $preservedAudiences;
        }

        return $context;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateContent(array $data, ?DashboardBanner $existingBanner = null): array
    {
        $template = (string) ($data['template'] ?? '');
        $existingDesignSettings = $existingBanner?->detail?->design_settings ?? [];
        $existingPalette = (string) ($existingDesignSettings['palette'] ?? '');
        $existingGradientPreset = (string) ($existingDesignSettings['gradient_preset'] ?? '');
        $existingAnnouncementLinePreset = (string) ($existingDesignSettings['announcement_line_preset'] ?? '');
        $existingInvitationPreset = (string) ($existingDesignSettings['invitation_gradient_preset'] ?? '');
        $existingInvitationLayout = (string) ($existingDesignSettings['invitation_layout'] ?? '1');

        $legacySystemPalette = $existingBanner !== null
            && $existingBanner->template === self::TEMPLATE_SYSTEM_UPDATE
            && $template === self::TEMPLATE_SYSTEM_UPDATE
            && array_key_exists($existingPalette, self::SYSTEM_UPDATE_LEGACY_PALETTES)
                ? $existingPalette
                : null;

        $legacyAnnouncementGradient = $existingBanner !== null
            && $existingBanner->template === self::TEMPLATE_ANNOUNCEMENT
            && $template === self::TEMPLATE_ANNOUNCEMENT
            && array_key_exists($existingGradientPreset, self::ANNOUNCEMENT_LEGACY_GRADIENTS)
                ? $existingGradientPreset
                : null;

        $legacyAnnouncementLinePreset = $existingBanner !== null
            && $existingBanner->template === self::TEMPLATE_ANNOUNCEMENT
            && $template === self::TEMPLATE_ANNOUNCEMENT
            && array_key_exists(
                $existingAnnouncementLinePreset,
                self::ANNOUNCEMENT_LAYOUT_TWO_LEGACY_LINE_COLORS
            )
                ? $existingAnnouncementLinePreset
                : null;

        $legacyInvitationPreset = $existingBanner !== null
            && $existingBanner->template === self::TEMPLATE_INVITATION
            && $template === self::TEMPLATE_INVITATION
            && $existingInvitationLayout === (string) ($data['invitation_layout'] ?? '1')
            && array_key_exists($existingInvitationPreset, self::INVITATION_LEGACY_GRADIENTS)
                ? $existingInvitationPreset
                : null;

        $legacyUrlButton = $existingBanner !== null
            && $existingBanner->template === $template
            && $this->hasUrlButtonAction($existingBanner)
            && in_array($template, [
                self::TEMPLATE_SYSTEM_UPDATE,
                self::TEMPLATE_ANNOUNCEMENT,
            ], true);

        if ($template === self::TEMPLATE_ANNOUNCEMENT) {
            $data['label'] = 'PENGUMUMAN';
        }

        if ($template === self::TEMPLATE_SYSTEM_UPDATE) {
            if (blank($data['label'] ?? null)) {
                $data['label'] = 'Update Sistem';
            }

            if (blank($data['palette'] ?? null)) {
                $data['palette'] = self::SYSTEM_UPDATE_DEFAULT_PALETTE;
            }

        }

        $invitationAllowedPresets = null;

        if ($template === self::TEMPLATE_INVITATION) {
            $invitationLayout = (string) ($data['invitation_layout'] ?? '1');

            if (blank($data['invitation_layout'] ?? null)) {
                $data['invitation_layout'] = '1';
            }

            $invitationAllowedPresets = $invitationLayout === '2'
                ? self::INVITATION_LAYOUT_TWO_GRADIENTS
                : self::INVITATION_LAYOUT_ONE_GRADIENTS;

            if ($legacyInvitationPreset !== null) {
                $invitationAllowedPresets[] = $legacyInvitationPreset;
            }

            if (blank($data['invitation_gradient_preset'] ?? null)) {
                $data['invitation_gradient_preset'] = $invitationLayout === '2'
                    ? self::INVITATION_LAYOUT_TWO_DEFAULT_GRADIENT
                    : self::INVITATION_DEFAULT_GRADIENT;
            }
        }

        if ($template === self::TEMPLATE_ANNOUNCEMENT) {
            if (blank($data['gradient_preset'] ?? null)) {
                $data['gradient_preset'] = self::ANNOUNCEMENT_DEFAULT_GRADIENT;
            }
        }

        if (in_array($template, [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO], true)) {
            if (blank($data['background_mode'] ?? null)) {
                $data['background_mode'] = 'color';
            }

        }

        if ($template === self::TEMPLATE_QUOTE_TWO && blank($data['quote2_accent_preset'] ?? null)) {
            $data['quote2_accent_preset'] = self::QUOTE_TWO_DEFAULT_ACCENT;
        }

        if ($template === self::TEMPLATE_QUOTE_MOTIVATION) {
            if (blank($data['quote_layout'] ?? null)) {
                $data['quote_layout'] = '1';
            }

            if (
                (string) $data['quote_layout'] === '2'
                && blank($data['quote2_accent_preset'] ?? null)
            ) {
                $data['quote2_accent_preset'] = self::QUOTE_TWO_DEFAULT_ACCENT;
            }
        }

        $rules = [
            'template' => ['required', 'string', Rule::in(self::TEMPLATES)],
            'label' => ['nullable', 'string', 'max:20'],
            'title' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:160'],
            'button_text' => ['nullable', 'string', 'max:30'],
            'button_url' => ['nullable', 'url:http,https', 'max:2048'],
            'button_action' => ['nullable', 'string', Rule::in(self::BUTTON_ACTIONS)],
            'background_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'text_color' => ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'content' => ['nullable', 'array'],
            'palette' => ['nullable', 'string'],
            'gradient_end_color' => ['nullable', 'string'],
            'gradient_preset' => ['nullable', 'string'],
            'announcement_layout' => ['nullable', 'string', Rule::in(['1', '2'])],

            'background_mode' => ['nullable', 'string'],
            'quote2_accent_preset' => ['nullable', 'string'],
            'quote_layout' => ['nullable', 'string', Rule::in(['1', '2'])],
        ];

        if ($template === self::TEMPLATE_SYSTEM_UPDATE) {
            $allowedSystemPalettes = array_keys(self::SYSTEM_UPDATE_PALETTES);

            if ($legacySystemPalette !== null) {
                $allowedSystemPalettes[] = $legacySystemPalette;
            }

            $rules['label'] = ['required', 'string', Rule::in(self::SYSTEM_UPDATE_LABELS)];
            $rules['palette'] = [
                'required',
                'string',
                Rule::in($allowedSystemPalettes),
            ];
            $rules['system_update_layout'] = [
                'sometimes',
                'required',
                'string',
                Rule::in(['1', '2']),
            ];
            $rules['background_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['text_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['button_action'] = [
                'nullable',
                'string',
                Rule::in($legacyUrlButton ? ['attachments', 'url'] : ['attachments']),
            ];
            $rules['button_url'] = $legacyUrlButton
                ? ['nullable', 'url:http,https', 'max:2048']
                : ['prohibited'];
        }

        if ($template === self::TEMPLATE_INVITATION) {
            $rules['invitation_layout'] = [
                'required',
                'string',
                Rule::in(['1', '2']),
            ];
            $rules['invitation_gradient_preset'] = [
                'required',
                'string',
                Rule::in($invitationAllowedPresets ?? []),
            ];
            $rules['button_text'] = ['required', 'string', 'max:30'];
            $rules['button_action'] = ['required', 'string', Rule::in(self::BUTTON_ACTIONS)];
            $rules['gradient_end_color'] = ['required', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }

        if ($template === self::TEMPLATE_ANNOUNCEMENT) {
            $allowedAnnouncementGradients = array_keys(self::ANNOUNCEMENT_GRADIENTS);

            if ($legacyAnnouncementGradient !== null) {
                $allowedAnnouncementGradients[] = $legacyAnnouncementGradient;
            }

            $allowedAnnouncementLinePresets = array_keys(self::ANNOUNCEMENT_LAYOUT_TWO_LINE_COLORS);

            if ($legacyAnnouncementLinePreset !== null) {
                $allowedAnnouncementLinePresets[] = $legacyAnnouncementLinePreset;
            }

            $rules['label'] = ['required', 'string', 'max:20'];
            $rules['button_text'] = ['required', 'string', 'max:30'];
            $rules['button_action'] = [
                'required',
                'string',
                Rule::in($legacyUrlButton ? ['attachments', 'url'] : ['attachments']),
            ];
            $rules['button_url'] = $legacyUrlButton
                ? ['nullable', 'url:http,https', 'max:2048']
                : ['prohibited'];
            $rules['announcement_layout'] = ['sometimes', 'required', 'string', Rule::in(['1', '2'])];
            $rules['announcement_line_preset'] = [
                'nullable',
                'string',
                Rule::in($allowedAnnouncementLinePresets),
            ];
            $rules['gradient_preset'] = [
                'required',
                'string',
                Rule::in($allowedAnnouncementGradients),
            ];
            $rules['background_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['text_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
        }

        if (in_array($template, [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO], true)) {
            $rules['title'] = ['nullable', 'string', 'max:60'];
            $rules['background_mode'] = [
                'required',
                'string',
                Rule::in(self::QUOTE_BACKGROUND_MODES),
            ];
        }

        foreach (self::CONTENT_LIMITS[$template] ?? [] as $field => $maxLength) {
            $rules["content.{$field}"] = ['nullable', 'string', "max:{$maxLength}"];
        }

        if ($template === self::TEMPLATE_QUOTE_MOTIVATION) {
            $rules['background_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['text_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['quote_layout'] = ['required', 'string', Rule::in(['1', '2'])];
            $rules['content.quote_text'] = ['required', 'string', 'max:500'];
            $rules['content.author_name'] = ['required', 'string', 'max:120'];

            if ((string) $data['quote_layout'] === '2') {
                $rules['quote2_accent_preset'] = [
                    'required',
                    'string',
                    Rule::in(array_keys(self::QUOTE_TWO_ACCENTS)),
                ];
            }
        }

        if ($template === self::TEMPLATE_QUOTE_TWO) {
            $rules['title'] = ['nullable', 'string', 'max:60'];
            $rules['quote2_accent_preset'] = [
                'required',
                'string',
                Rule::in(array_keys(self::QUOTE_TWO_ACCENTS)),
            ];
            $rules['background_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['text_color'] = ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'];
            $rules['content.quote2_text'] = ['required', 'string', 'max:500'];
            $rules['content.quote2_author_name'] = ['required', 'string', 'max:120'];
        }

        $validated = Validator::make($data, $rules)->validate();

        $validated['label'] = filled($validated['label'] ?? null)
            ? trim((string) $validated['label'])
            : null;

        $validated['button_text'] = filled($validated['button_text'] ?? null)
            ? trim((string) $validated['button_text'])
            : null;

        $allowedContentKeys = array_keys(self::CONTENT_LIMITS[$template] ?? []);

        $validated['content'] = array_intersect_key(
            is_array($validated['content'] ?? null) ? $validated['content'] : [],
            array_flip($allowedContentKeys)
        );

        if ($validated['content'] !== []) {
            $validated['content'] = array_filter(
                array_map(
                    static fn (mixed $value): mixed => is_string($value) ? trim($value) : $value,
                    $validated['content']
                ),
                static fn (mixed $value): bool => $value !== null && $value !== ''
            );
        }

        if ($template === self::TEMPLATE_QUOTE_MOTIVATION) {
            $quoteErrors = [];

            if (blank($validated['content']['quote_text'] ?? null)) {
                $quoteErrors['content.quote_text'] = 'Kutipan wajib diisi.';
            }

            if (blank($validated['content']['author_name'] ?? null)) {
                $quoteErrors['content.author_name'] = 'Nama pengutip wajib diisi.';
            }

            if ($quoteErrors !== []) {
                throw ValidationException::withMessages($quoteErrors);
            }

            if (blank($validated['title'] ?? null)) {
                $firstLine = (string) Str::of((string) $validated['content']['quote_text'])
                    ->explode("\n")
                    ->first();

                $validated['title'] = Str::limit(
                    trim($firstLine) !== '' ? trim($firstLine) : (string) $validated['content']['author_name'],
                    60,
                    ''
                );
            }
        }

        if ($template === self::TEMPLATE_QUOTE_TWO) {
            $quoteTwoErrors = [];

            if (blank($validated['content']['quote2_text'] ?? null)) {
                $quoteTwoErrors['content.quote2_text'] = 'Teks kutipan wajib diisi.';
            }

            if (blank($validated['content']['quote2_author_name'] ?? null)) {
                $quoteTwoErrors['content.quote2_author_name'] = 'Nama/jabatan pengutip wajib diisi.';
            }

            if ($quoteTwoErrors !== []) {
                throw ValidationException::withMessages($quoteTwoErrors);
            }

            if (blank($validated['title'] ?? null)) {
                $firstLine = (string) Str::of((string) $validated['content']['quote2_text'])
                    ->explode("\n")
                    ->first();

                $validated['title'] = Str::limit(
                    trim($firstLine) !== '' ? trim($firstLine) : (string) $validated['content']['quote2_author_name'],
                    60,
                    ''
                );
            }
        }

        return $validated;
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array{background_color: string, text_color: string, content: array<string, mixed>|null, design_settings: array<string, mixed>|null}
     */
    private function resolvePresentation(array $validated): array
    {
        $template = (string) $validated['template'];
        $content = isset($validated['content']) && is_array($validated['content'])
            ? $validated['content']
            : [];

        if ($template === self::TEMPLATE_SYSTEM_UPDATE) {
            $paletteKey = (string) $validated['palette'];
            $layout = (string) ($validated['system_update_layout'] ?? '1');
            $palette = self::SYSTEM_UPDATE_ALL_PALETTES[$paletteKey];
            $layoutTwoPalettes = self::SYSTEM_UPDATE_LAYOUT_TWO_WAVES
                + self::SYSTEM_UPDATE_LAYOUT_TWO_LEGACY_WAVES;
            $layoutTwoPalette = $layoutTwoPalettes[$paletteKey];
            $textColor = $paletteKey === 'white' ? '#111827' : '#FFFFFF';

            if ($layout === '1') {
                $this->assertContrast($palette['start'], $textColor, 'palette');
                $this->assertContrast($palette['end'], $textColor, 'palette');
            } else {
                $layoutTwoColors = array_merge(
                    array_values($layoutTwoPalette['base']),
                    array_values($layoutTwoPalette['wave']),
                    array_values($layoutTwoPalette['blob'])
                );

                foreach ($layoutTwoColors as $color) {
                    $this->assertContrast($color, $textColor, 'palette');
                }
            }

            return [
                'background_color' => $layout === '2'
                    ? $layoutTwoPalette['base']['start']
                    : $palette['start'],
                'text_color' => $textColor,
                'content' => $content === [] ? null : $content,
                'design_settings' => [
                    'palette' => $paletteKey,
                    'system_update_layout' => $layout,
                ],
            ];
        }

        if ($template === self::TEMPLATE_ANNOUNCEMENT) {
            $presetKey = (string) $validated['gradient_preset'];
            $layout = (string) ($validated['announcement_layout'] ?? '1');
            $allAnnouncementGradients = self::ANNOUNCEMENT_GRADIENTS
                + self::ANNOUNCEMENT_LEGACY_GRADIENTS;

            $preset = $allAnnouncementGradients[$presetKey];
            $textColor = $presetKey === 'white' ? '#111827' : '#FFFFFF';

            $linePresetKey = (string) (
                $validated['announcement_line_preset']
                ?? self::ANNOUNCEMENT_LAYOUT_TWO_DEFAULT_LINE_COLOR
            );

            if ($layout === '1') {
                $this->assertContrast($preset['start'], $textColor, 'gradient_preset');
                $this->assertContrast($preset['end'], $textColor, 'gradient_preset');
            }

            return [
                'background_color' => $layout === '2' ? '#FAFAFA' : $preset['start'],
                'text_color' => $layout === '2' ? '#0F172A' : $textColor,
                'content' => $content === [] ? null : $content,
                'design_settings' => [
                    'gradient_preset' => $presetKey,
                    'announcement_layout' => $layout,
                    'announcement_line_preset' => $linePresetKey,
                ],
            ];
        }

        if ($template === self::TEMPLATE_QUOTE_TWO) {
            $background = (string) ($validated['background_color'] ?? self::QUOTE_TWO_BACKGROUND);
            $text = (string) ($validated['text_color'] ?? self::QUOTE_TWO_TEXT);

            return [
                'background_color' => $background,
                'text_color' => $text,
                'content' => $content === [] ? null : $content,
                'design_settings' => [
                    'quote2_accent_preset' => (string) $validated['quote2_accent_preset'],
                    'background_mode' => (string) $validated['background_mode'],
                ],
            ];
        }

        if ($template === self::TEMPLATE_QUOTE_MOTIVATION) {
            $quoteLayout = (string) $validated['quote_layout'];
            $background = (string) ($validated['background_color'] ?? (
                $quoteLayout === '2' ? self::QUOTE_TWO_BACKGROUND : '#D6D6D2'
            ));
            $text = (string) ($validated['text_color'] ?? (
                $quoteLayout === '2' ? self::QUOTE_TWO_TEXT : '#1E293B'
            ));

            return [
                'background_color' => $background,
                'text_color' => $text,
                'content' => $content === [] ? null : $content,
                'design_settings' => [
                    'quote_layout' => $quoteLayout,
                    'quote2_accent_preset' => (string) (
                        $validated['quote2_accent_preset'] ?? self::QUOTE_TWO_DEFAULT_ACCENT
                    ),
                    'background_mode' => (string) $validated['background_mode'],
                ],
            ];
        }

        if ($template === self::TEMPLATE_INVITATION) {
            $presetKey = (string) $validated['invitation_gradient_preset'];
            $preset = self::INVITATION_ALL_GRADIENTS[$presetKey];
            $layout = (string) $validated['invitation_layout'];

            if ($layout === '2') {
                $background = (string) $preset['start'];
                $backgroundEnd = (string) $preset['end'];
                $textColor = $presetKey === 'layout2_black'
                    ? '#FFFFFF'
                    : '#111827';

                $this->assertContrast($background, $textColor, 'background_color');
            } else {
                $background = (string) $preset['start'];
                $backgroundEnd = (string) $preset['end'];
                $textColor = $presetKey === 'layout2_white'
                    ? '#111827'
                    : '#FFFFFF';

                $this->assertContrast($background, $textColor, 'background_color');
                $this->assertContrast($backgroundEnd, $textColor, 'gradient_end_color');
            }

            return [
                'background_color' => $background,
                'text_color' => $textColor,
                'content' => $content === [] ? null : $content,
                'design_settings' => [
                    'background_end' => $backgroundEnd,
                    'invitation_gradient_preset' => $presetKey,
                    'invitation_layout' => $layout,
                ],
            ];
        }

        throw new DashboardBannerException('Template banner tidak didukung.');
    }

    private function assertContrast(string $background, string $text, string $errorKey): void
    {
        if ($this->contrastRatio($background, $text) < 4.5) {
            throw ValidationException::withMessages([
                $errorKey => 'Kombinasi warna teks dan latar harus memiliki rasio kontras minimal 4.5:1.',
            ]);
        }
    }

    private function contrastRatio(string $background, string $text): float
    {
        $luminance = static function (string $hex): float {
            $hex = ltrim($hex, '#');

            $channels = [
                hexdec(substr($hex, 0, 2)) / 255,
                hexdec(substr($hex, 2, 2)) / 255,
                hexdec(substr($hex, 4, 2)) / 255,
            ];

            $linear = array_map(
                static fn (float $channel): float => $channel <= 0.04045
                    ? $channel / 12.92
                    : (($channel + 0.055) / 1.055) ** 2.4,
                $channels
            );

            return 0.2126 * $linear[0]
                + 0.7152 * $linear[1]
                + 0.0722 * $linear[2];
        };

        $backgroundLuminance = $luminance($background);
        $textLuminance = $luminance($text);

        $lighter = max($backgroundLuminance, $textLuminance);
        $darker = min($backgroundLuminance, $textLuminance);

        return ($lighter + 0.05) / ($darker + 0.05);
    }

    /**
     * @return array{files: array<int, UploadedFile>, remove_ids: array<int, int>}
     */
    private function validateAttachmentsInput(array $data, ?DashboardBanner $existingBanner = null): array
    {
        $files = $data['attachments'] ?? [];

        if (! is_array($files)) {
            throw ValidationException::withMessages([
                'attachments' => 'Lampiran harus diunggah sebagai daftar file.',
            ]);
        }

        if (
            ($data['template'] ?? null) === self::TEMPLATE_INVITATION
            && ($data['button_action'] ?? null) === 'url'
            && $files !== []
        ) {
            throw ValidationException::withMessages([
                'attachments' => 'Lampiran tidak diperbolehkan ketika tombol Undangan menggunakan tautan eksternal.',
            ]);
        }

        $removeIds = $data['remove_attachment_ids'] ?? [];

        if (! is_array($removeIds)) {
            throw ValidationException::withMessages([
                'remove_attachment_ids' => 'Daftar lampiran yang dihapus tidak valid.',
            ]);
        }

        $removeIds = array_values(array_unique(array_filter(
            array_map(static fn (mixed $id): int => (int) $id, $removeIds),
            static fn (int $id): bool => $id > 0
        )));

        $maxAttachments = in_array($data['template'] ?? null, [
            self::TEMPLATE_INVITATION,
            self::TEMPLATE_SYSTEM_UPDATE,
            self::TEMPLATE_ANNOUNCEMENT,
        ], true)
            ? max(1, (int) $existingBanner?->attachments()->count())
            : self::MAX_ATTACHMENTS;

        if (count($files) > $maxAttachments) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal '.$maxAttachments.' lampiran per banner.',
            ]);
        }

        foreach ($files as $index => $file) {
            if (! $file instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    "attachments.{$index}" => 'Lampiran tidak valid.',
                ]);
            }

            if ((int) $file->getSize() > self::MAX_ATTACHMENT_KILOBYTES * 1024) {
                throw ValidationException::withMessages([
                    "attachments.{$index}" => 'Ukuran setiap lampiran maksimal 20 MB.',
                ]);
            }

            $actualMime = $this->detectAttachmentMime($file);
            $originalExtension = strtolower((string) $file->getClientOriginalExtension());
            $allowedExtensions = self::ATTACHMENT_MIME_EXTENSIONS[$actualMime] ?? [];

            if (
                $allowedExtensions === []
                || $originalExtension === ''
                || ! in_array($originalExtension, $allowedExtensions, true)
            ) {
                throw ValidationException::withMessages([
                    "attachments.{$index}" => 'Lampiran harus berformat PDF, DOC, DOCX, XLS, atau XLSX dan sesuai dengan isi file.',
                ]);
            }
        }

        return [
            'files' => array_values($files),
            'remove_ids' => $removeIds,
        ];
    }

    private function detectAttachmentMime(UploadedFile $file): string
    {
        $mimeType = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());

        return is_string($mimeType) ? strtolower($mimeType) : '';
    }

    /**
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{original_name: string, file_path: string, mime_type: string, file_size: int}>
     */
    private function storeUploadedAttachments(array $files): array
    {
        $stored = [];

        try {
            foreach ($files as $file) {
                $mimeType = $this->detectAttachmentMime($file);
                $extension = strtolower((string) $file->getClientOriginalExtension());
                $fileSize = (int) $file->getSize();

                $path = $file->storeAs(
                    'dashboard-banners/attachments',
                    Str::uuid()->toString().'.'.$extension,
                    'local'
                );

                if (! is_string($path)) {
                    throw new DashboardBannerException('Lampiran banner gagal disimpan.');
                }

                $stored[] = [
                    'original_name' => $this->sanitizeOriginalName(
                        $file->getClientOriginalName(),
                        $extension
                    ),
                    'file_path' => $path,
                    'mime_type' => $mimeType,
                    'file_size' => $fileSize,
                ];
            }

            return $stored;
        } catch (Throwable $exception) {
            if ($stored !== []) {
                $this->deleteMediaPaths(array_column($stored, 'file_path'));
            }

            throw $exception;
        }
    }

    /**
     * Validasi input media Quote/Motivasi (gambar latar dan audio).
     * Keduanya belum disimpan di tahap ini.
     *
     * @param  array<string, mixed>  $data
     * @return array{image: UploadedFile|null, audio: UploadedFile|null, remove_image: bool, remove_audio: bool, image_mime: string|null, image_extension: string|null, audio_mime: string|null, audio_extension: string|null}
     */
    private function validateMediaInput(array $data): array
    {
        $image = $data['background_image'] ?? null;
        $audio = $data['audio'] ?? null;

        $result = [
            'image' => null,
            'audio' => null,
            'remove_image' => (bool) ($data['remove_background_image'] ?? false),
            'remove_audio' => (bool) ($data['remove_audio'] ?? false),
            'image_mime' => null,
            'image_extension' => null,
            'audio_mime' => null,
            'audio_extension' => null,
        ];

        if ($image !== null) {
            if (! $image instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'background_image' => 'Gambar latar tidak valid.',
                ]);
            }

            if ((int) $image->getSize() > self::MAX_IMAGE_KILOBYTES * 1024) {
                throw ValidationException::withMessages([
                    'background_image' => 'Ukuran gambar latar maksimal 10 MB.',
                ]);
            }

            $mime = $this->detectAttachmentMime($image);
            $clientExtension = strtolower((string) $image->getClientOriginalExtension());
            $allowedExtensions = self::IMAGE_MIME_EXTENSIONS[$mime] ?? [];

            $imageInfo = @getimagesize($image->getRealPath());
            $actualMime = $imageInfo !== false && isset($imageInfo['mime'])
                ? strtolower((string) $imageInfo['mime'])
                : null;

            if (
                $allowedExtensions === []
                || $clientExtension === ''
                || ! in_array($clientExtension, $allowedExtensions, true)
                || $actualMime !== $mime
                || ! isset($imageInfo[0], $imageInfo[1])
                || $imageInfo[0] < 1
                || $imageInfo[1] < 1
                || $imageInfo[0] > 1920
                || $imageInfo[1] > 1920
            ) {
                throw ValidationException::withMessages([
                    'background_image' => 'Gambar latar harus berformat JPG, PNG, atau WEBP, sesuai isi file, dan maksimal 1920 × 1920 piksel.',
                ]);
            }

            $result['image'] = $image;
            $result['image_mime'] = $mime;
            $result['image_extension'] = $mime === 'image/jpeg' ? 'jpg' : $allowedExtensions[0];
        }

        if ($audio !== null) {
            if (! $audio instanceof UploadedFile) {
                throw ValidationException::withMessages([
                    'audio' => 'Audio tidak valid.',
                ]);
            }

            if ((int) $audio->getSize() > self::MAX_AUDIO_KILOBYTES * 1024) {
                throw ValidationException::withMessages([
                    'audio' => 'Ukuran audio maksimal 20 MB.',
                ]);
            }

            $mime = $this->detectAttachmentMime($audio);
            $clientExtension = strtolower((string) $audio->getClientOriginalExtension());
            $allowedExtensions = self::AUDIO_MIME_EXTENSIONS[$mime] ?? [];

            if (
                $allowedExtensions === []
                || $clientExtension === ''
                || ! in_array($clientExtension, $allowedExtensions, true)
            ) {
                throw ValidationException::withMessages([
                    'audio' => 'Audio harus berformat MP3, WAV, OGG, WEBM, atau M4A dan sesuai isi file.',
                ]);
            }

            $result['audio'] = $audio;
            $result['audio_mime'] = $mime;
            $result['audio_extension'] = $allowedExtensions[0];
        }

        return $result;
    }

    /**
     * Simpan satu file media ke storage privat yang sama dengan lampiran.
     *
     * @return array{original_name: string, file_path: string, mime_type: string, file_size: int}
     */
    private function storeMediaFile(UploadedFile $file, string $mimeType, string $extension): array
    {
        $path = $file->storeAs(
            'dashboard-banners/attachments',
            Str::uuid()->toString().'.'.$extension,
            'local'
        );

        if (! is_string($path)) {
            throw new DashboardBannerException('File media banner gagal disimpan.');
        }

        return [
            'original_name' => $this->sanitizeOriginalName($file->getClientOriginalName(), $extension),
            'file_path' => $path,
            'mime_type' => $mimeType,
            'file_size' => (int) $file->getSize(),
        ];
    }

    /**
     * @param  array<string, mixed>|null  $presentationDesign
     * @return array<string, mixed>|null
     */
    private function designSettingsWithQuoteMedia(
        ?array $presentationDesign,
        ?int $backgroundAttachmentId,
        ?int $audioAttachmentId
    ): ?array {
        $design = $presentationDesign ?? [];

        $design['background_attachment_id'] = $backgroundAttachmentId;
        $design['audio_attachment_id'] = $audioAttachmentId;

        return $design;
    }

    private function sanitizeOriginalName(string $originalName, string $extension): string
    {
        $name = basename(str_replace('\\', '/', $originalName));
        $name = (string) preg_replace('/[\x00-\x1F\x7F]+/u', '', $name);
        $name = (string) preg_replace('/[^\pL\pN ._-]+/u', '-', $name);
        $name = trim($name, " .\t\n\r\0\x0B");
        $baseName = pathinfo($name, PATHINFO_FILENAME);

        if ($baseName === '' || $baseName === '.' || $baseName === '..') {
            $baseName = 'lampiran';
        }

        return Str::limit($baseName, 180, '').'.'.$extension;
    }

    private function hasUrlButtonAction(DashboardBanner $banner): bool
    {
        return $banner->button_action === 'url'
            || ($banner->button_action === null && filled($banner->button_url));
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<int, int>  $removeIds
     * @return array{button_text: string|null, button_url: string|null, button_action: string|null}
     */
    private function resolveButton(
        array $validated,
        ?DashboardBanner $banner,
        array $removeIds,
        int $newAttachmentCount
    ): array {
        $template = (string) $validated['template'];
        $buttonText = $validated['button_text'] ?? null;
        $buttonUrl = $validated['button_url'] ?? null;
        $buttonAction = $validated['button_action'] ?? null;

        if (in_array($template, [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO], true)) {
            return [
                'button_text' => null,
                'button_url' => null,
                'button_action' => null,
            ];
        }

        if (
            $template === self::TEMPLATE_SYSTEM_UPDATE
            && $buttonAction === null
            && $buttonText === null
            && $buttonUrl === null
        ) {
            return [
                'button_text' => null,
                'button_url' => null,
                'button_action' => null,
            ];
        }

        if ($buttonText === null) {
            throw ValidationException::withMessages([
                'button_text' => 'Teks tombol wajib diisi ketika tombol ditampilkan.',
            ]);
        }

        if ($buttonAction === null) {
            throw ValidationException::withMessages([
                'button_action' => 'Pilih tujuan tombol: tautan eksternal atau daftar lampiran.',
            ]);
        }

        if ($buttonAction === 'url') {
            if ($buttonUrl === null) {
                throw ValidationException::withMessages([
                    'button_url' => 'URL tombol wajib diisi untuk tujuan tautan eksternal.',
                ]);
            }

            return [
                'button_text' => $buttonText,
                'button_url' => $buttonUrl,
                'button_action' => 'url',
            ];
        }

        if ($buttonUrl !== null) {
            throw ValidationException::withMessages([
                'button_url' => 'URL tombol harus kosong ketika tujuan tombol adalah lampiran.',
            ]);
        }

        $existingAttachmentCount = $banner === null
            ? 0
            : $this->remainingAttachmentCount($banner, $removeIds);

        if ($existingAttachmentCount + $newAttachmentCount < 1) {
            throw ValidationException::withMessages([
                'attachments' => 'Unggah minimal satu lampiran ketika tombol membuka daftar lampiran.',
            ]);
        }

        return [
            'button_text' => $buttonText,
            'button_url' => null,
            'button_action' => 'attachments',
        ];
    }

    /**
     * @param  array<int, int>  $removeIds
     */
    private function remainingAttachmentCount(DashboardBanner $banner, array $removeIds): int
    {
        $query = $banner->attachments();

        if ($removeIds !== []) {
            $validIds = (clone $query)
                ->whereIn('id', $removeIds)
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            if (count($validIds) !== count($removeIds)) {
                throw ValidationException::withMessages([
                    'remove_attachment_ids' => 'Terdapat lampiran yang tidak berasal dari banner ini.',
                ]);
            }

            $query->whereNotIn('id', $removeIds);
        }

        return (clone $query)->count();
    }

    /**
     * Hanya file di dalam direktori dashboard-banners yang boleh dihapus
     * dari storage privat, agar path manipulatif pada record lama tidak
     * menyentuh file milik fitur lain.
     *
     * @param  array<int, mixed>  $paths
     * @return array<int, string>
     */
    private function deletableStoragePaths(array $paths): array
    {
        return array_values(array_unique(array_filter(
            $paths,
            static function (mixed $path): bool {
                if (! is_string($path) || trim($path) === '' || str_contains($path, "\0")) {
                    return false;
                }

                $normalized = str_replace('\\', '/', $path);

                if (
                    str_starts_with($normalized, '/')
                    || preg_match('/^[A-Za-z][A-Za-z0-9+.-]*:/', $normalized) === 1
                    || ! str_starts_with($normalized, 'dashboard-banners/')
                ) {
                    return false;
                }

                foreach (explode('/', $normalized) as $segment) {
                    if ($segment === '' || $segment === '.' || $segment === '..') {
                        return false;
                    }
                }

                return true;
            }
        )));
    }

    /**
     * @param  array<string, mixed>|null  $content
     * @param  array<string, mixed>|null  $designSettings
     */
    private function persistDetail(
        DashboardBanner $banner,
        ?array $content,
        ?array $designSettings
    ): void {
        $banner->detail()->updateOrCreate([], [
            'content' => $content,
            'design_settings' => $designSettings,
        ]);
    }

    public function create(User $actor, array $data): DashboardBanner
    {
        Gate::forUser($actor)->authorize('create', DashboardBanner::class);

        $context = $this->resolveCreationContext(
            $actor,
            is_array($data['audiences'] ?? null) ? $data['audiences'] : []
        );

        $validated = $this->validateContent($data);

        if (in_array($validated['template'], [
            self::TEMPLATE_INVITATION,
            self::TEMPLATE_SYSTEM_UPDATE,
        ], true)) {
            $validated['description'] = null;
        }
        $presentation = $this->resolvePresentation($validated);
        $attachmentInput = $this->validateAttachmentsInput($data);

        $button = $this->resolveButton(
            $validated,
            null,
            [],
            count($attachmentInput['files'])
        );

        $supportsQuoteMedia = in_array(
            $validated['template'],
            [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO],
            true
        );
        $media = $supportsQuoteMedia ? $this->validateMediaInput($data) : null;
        $storedMediaImage = null;
        $storedMediaAudio = null;

        if ($supportsQuoteMedia) {
            $mediaFileCount = ($media['image'] !== null ? 1 : 0) + ($media['audio'] !== null ? 1 : 0);

            if ($mediaFileCount > 0
                && count($attachmentInput['files']) + $mediaFileCount > self::MAX_ATTACHMENTS) {
                throw ValidationException::withMessages([
                    'attachments' => 'Maksimal '.self::MAX_ATTACHMENTS.' lampiran per banner.',
                ]);
            }

            if (($validated['background_mode'] ?? 'color') === 'image' && $media['image'] === null) {
                throw ValidationException::withMessages([
                    'background_image' => 'Unggah gambar latar untuk mode background gambar.',
                ]);
            }

            $storedMediaImage = $media['image'] !== null
                ? $this->storeMediaFile($media['image'], (string) $media['image_mime'], (string) $media['image_extension'])
                : null;
            $storedMediaAudio = $media['audio'] !== null
                ? $this->storeMediaFile($media['audio'], (string) $media['audio_mime'], (string) $media['audio_extension'])
                : null;
        }

        $storedAttachments = $attachmentInput['files'] === []
            ? []
            : $this->storeUploadedAttachments($attachmentInput['files']);

        try {
            return DB::transaction(function () use (
                $actor,
                $context,
                $validated,
                $presentation,
                $button,
                $storedAttachments,
                $storedMediaImage,
                $storedMediaAudio
            ): DashboardBanner {
                $banner = DashboardBanner::create([
                    'owner_user_id' => $context['owner_user_id'],
                    'template' => $validated['template'],
                    'label' => $validated['label'] ?? null,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'button_text' => $button['button_text'],
                    'button_url' => $button['button_url'],
                    'button_action' => $button['button_action'],
                    'highlight_text' => null,
                    'quote_text' => null,
                    'background_color' => $presentation['background_color'],
                    'text_color' => $presentation['text_color'],
                    'image_path' => null,
                    'audio_path' => null,
                    'starts_at' => $validated['starts_at'] ?? null,
                    'ends_at' => $validated['ends_at'] ?? null,
                    'position' => $validated['position'] ?? 0,
                    'is_active' => false,
                    'created_by' => $actor->id,
                    'updated_by' => $actor->id,
                ]);

                $banner->targets()->createMany(
                    array_map(
                        fn (string $audience): array => ['audience' => $audience],
                        $context['audiences']
                    )
                );

                $createdAttachments = [];

                foreach ($storedAttachments as $index => $attachment) {
                    $createdAttachments[] = $banner->attachments()->create([
                        'original_name' => $attachment['original_name'],
                        'file_path' => $attachment['file_path'],
                        'mime_type' => $attachment['mime_type'],
                        'file_size' => $attachment['file_size'],
                        'position' => $index + 1,
                    ]);
                }

                $quoteBackgroundAttachment = null;
                $quoteAudioAttachment = null;
                $nextMediaPosition = count($createdAttachments) + 1;

                if ($storedMediaImage !== null) {
                    $quoteBackgroundAttachment = $banner->attachments()->create([
                        'original_name' => $storedMediaImage['original_name'],
                        'file_path' => $storedMediaImage['file_path'],
                        'mime_type' => $storedMediaImage['mime_type'],
                        'file_size' => $storedMediaImage['file_size'],
                        'position' => $nextMediaPosition++,
                    ]);
                }

                if ($storedMediaAudio !== null) {
                    $quoteAudioAttachment = $banner->attachments()->create([
                        'original_name' => $storedMediaAudio['original_name'],
                        'file_path' => $storedMediaAudio['file_path'],
                        'mime_type' => $storedMediaAudio['mime_type'],
                        'file_size' => $storedMediaAudio['file_size'],
                        'position' => $nextMediaPosition++,
                    ]);
                }

                $designSettings = $presentation['design_settings'];

                if (in_array(
                    $validated['template'],
                    [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO],
                    true
                )) {
                    $designSettings = $this->designSettingsWithQuoteMedia(
                        $designSettings,
                        $quoteBackgroundAttachment?->id !== null ? (int) $quoteBackgroundAttachment->id : null,
                        $quoteAudioAttachment?->id !== null ? (int) $quoteAudioAttachment->id : null
                    );
                }

                $this->persistDetail(
                    $banner,
                    $presentation['content'],
                    $designSettings
                );

                activity('dashboard-banner')
                    ->performedOn($banner)
                    ->causedBy($actor)
                    ->withProperties([
                        'action' => 'created',
                        'template' => $validated['template'],
                        'audiences' => $context['audiences'],
                        'owner_user_id' => $context['owner_user_id'],
                        'is_active' => false,
                        'button_action' => $button['button_action'],
                        'attachment_count' => count($storedAttachments),
                    ])
                    ->log('Banner dashboard dibuat.');

                return $banner->load(['targets', 'detail', 'attachments']);
            });
        } catch (Throwable $exception) {
            $cleanupPaths = array_column($storedAttachments, 'file_path');

            foreach ([$storedMediaImage, $storedMediaAudio] as $storedMedia) {
                if ($storedMedia !== null) {
                    $cleanupPaths[] = $storedMedia['file_path'];
                }
            }

            if ($cleanupPaths !== []) {
                $this->deleteMediaPaths($cleanupPaths);
            }

            throw $exception;
        }
    }

    public function update(User $actor, DashboardBanner $banner, array $data): DashboardBanner
    {
        Gate::forUser($actor)->authorize('update', $banner);

        $context = $this->resolveUpdateContext(
            $actor,
            $banner,
            is_array($data['audiences'] ?? null) ? $data['audiences'] : []
        );

        $validated = $this->validateContent($data, $banner);

        if (in_array($validated['template'], [
            self::TEMPLATE_INVITATION,
            self::TEMPLATE_SYSTEM_UPDATE,
        ], true)) {
            $validated['description'] = $banner->template === $validated['template']
                ? $banner->description
                : null;
        }
        $presentation = $this->resolvePresentation($validated);
        $attachmentInput = $this->validateAttachmentsInput($data, $banner);

        $isLegacyInvitationUrlWithAttachments = $validated['template'] === self::TEMPLATE_INVITATION
            && $banner->template === self::TEMPLATE_INVITATION
            && $this->hasUrlButtonAction($banner)
            && $banner->attachments()->exists();

        if (
            $validated['template'] === self::TEMPLATE_INVITATION
            && ($validated['button_action'] ?? null) === 'url'
            && ! $isLegacyInvitationUrlWithAttachments
        ) {
            $existingAttachmentIds = $banner->attachments()
                ->pluck('id')
                ->map(static fn (mixed $id): int => (int) $id)
                ->all();

            $attachmentInput['remove_ids'] = array_values(array_unique(array_merge(
                $attachmentInput['remove_ids'],
                $existingAttachmentIds
            )));
        }

        $remainingAttachmentCount = $this->remainingAttachmentCount(
            $banner,
            $attachmentInput['remove_ids']
        );

        $maxAttachments = in_array($validated['template'], [
            self::TEMPLATE_INVITATION,
            self::TEMPLATE_SYSTEM_UPDATE,
            self::TEMPLATE_ANNOUNCEMENT,
        ], true)
            ? max(1, $banner->attachments()->count())
            : self::MAX_ATTACHMENTS;

        if ($remainingAttachmentCount + count($attachmentInput['files']) > $maxAttachments) {
            throw ValidationException::withMessages([
                'attachments' => 'Maksimal '.$maxAttachments.' lampiran per banner.',
            ]);
        }

        $button = $this->resolveButton(
            $validated,
            $banner,
            $attachmentInput['remove_ids'],
            count($attachmentInput['files'])
        );

        $supportsQuoteMedia = in_array(
            $validated['template'],
            [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO],
            true
        );
        $media = $supportsQuoteMedia ? $this->validateMediaInput($data) : null;
        $storedMediaImage = null;
        $storedMediaAudio = null;
        $existingDesignSettings = [];
        $existingBackgroundAttachmentId = null;
        $existingAudioAttachmentId = null;

        if ($supportsQuoteMedia) {
            $existingDesignSettings = $banner->detail()->first()?->design_settings ?? [];
            $existingBackgroundAttachmentId = isset($existingDesignSettings['background_attachment_id'])
                ? (int) $existingDesignSettings['background_attachment_id']
                : null;
            $existingAudioAttachmentId = isset($existingDesignSettings['audio_attachment_id'])
                ? (int) $existingDesignSettings['audio_attachment_id']
                : null;

            $mediaFileCount = ($media['image'] !== null ? 1 : 0) + ($media['audio'] !== null ? 1 : 0);

            if ($remainingAttachmentCount + count($attachmentInput['files']) + $mediaFileCount > self::MAX_ATTACHMENTS) {
                throw ValidationException::withMessages([
                    'attachments' => 'Maksimal '.self::MAX_ATTACHMENTS.' lampiran per banner.',
                ]);
            }

            $hasUsableExistingBackground = $existingBackgroundAttachmentId !== null
                && ! $media['remove_image']
                && ! in_array($existingBackgroundAttachmentId, $attachmentInput['remove_ids'], true);

            if (($validated['background_mode'] ?? 'color') === 'image'
                && $media['image'] === null
                && ! $hasUsableExistingBackground) {
                throw ValidationException::withMessages([
                    'background_image' => 'Unggah gambar latar untuk mode background gambar.',
                ]);
            }

            $storedMediaImage = $media['image'] !== null
                ? $this->storeMediaFile($media['image'], (string) $media['image_mime'], (string) $media['image_extension'])
                : null;
            $storedMediaAudio = $media['audio'] !== null
                ? $this->storeMediaFile($media['audio'], (string) $media['audio_mime'], (string) $media['audio_extension'])
                : null;
        }

        $storedAttachments = $attachmentInput['files'] === []
            ? []
            : $this->storeUploadedAttachments($attachmentInput['files']);

        try {
            $result = DB::transaction(function () use (
                $actor,
                $banner,
                $context,
                $validated,
                $presentation,
                $attachmentInput,
                $button,
                $storedAttachments,
                $media,
                $storedMediaImage,
                $storedMediaAudio,
                $existingBackgroundAttachmentId,
                $existingAudioAttachmentId
            ): array {
                $lockedBanner = DashboardBanner::query()
                    ->lockForUpdate()
                    ->findOrFail($banner->id);

                Gate::forUser($actor)->authorize('update', $lockedBanner);

                $oldPaths = array_values(array_filter([
                    $lockedBanner->image_path,
                    $lockedBanner->audio_path,
                ]));

                $allRemoveIds = $attachmentInput['remove_ids'];

                if ($media !== null) {
                    if ($existingBackgroundAttachmentId !== null
                        && ($media['image'] !== null
                            || $media['remove_image']
                            || ($validated['background_mode'] ?? 'color') !== 'image')) {
                        $allRemoveIds[] = $existingBackgroundAttachmentId;
                    }

                    if ($existingAudioAttachmentId !== null
                        && ($media['audio'] !== null || $media['remove_audio'])) {
                        $allRemoveIds[] = $existingAudioAttachmentId;
                    }
                }

                $allRemoveIds = array_values(array_unique($allRemoveIds));

                if ($allRemoveIds !== []) {
                    $oldPaths = array_merge(
                        $oldPaths,
                        $lockedBanner->attachments()
                            ->whereIn('id', $allRemoveIds)
                            ->pluck('file_path')
                            ->all()
                    );

                    $lockedBanner->attachments()
                        ->whereIn('id', $allRemoveIds)
                        ->delete();
                }

                $nextPosition = (int) $lockedBanner->attachments()->max('position') + 1;

                $createdAttachments = [];

                foreach ($storedAttachments as $index => $attachment) {
                    $createdAttachments[] = $lockedBanner->attachments()->create([
                        'original_name' => $attachment['original_name'],
                        'file_path' => $attachment['file_path'],
                        'mime_type' => $attachment['mime_type'],
                        'file_size' => $attachment['file_size'],
                        'position' => $nextPosition + $index,
                    ]);
                }

                $quoteBackgroundAttachment = null;
                $quoteAudioAttachment = null;
                $nextMediaPosition = $nextPosition + count($createdAttachments);

                if ($storedMediaImage !== null) {
                    $quoteBackgroundAttachment = $lockedBanner->attachments()->create([
                        'original_name' => $storedMediaImage['original_name'],
                        'file_path' => $storedMediaImage['file_path'],
                        'mime_type' => $storedMediaImage['mime_type'],
                        'file_size' => $storedMediaImage['file_size'],
                        'position' => $nextMediaPosition++,
                    ]);
                }

                if ($storedMediaAudio !== null) {
                    $quoteAudioAttachment = $lockedBanner->attachments()->create([
                        'original_name' => $storedMediaAudio['original_name'],
                        'file_path' => $storedMediaAudio['file_path'],
                        'mime_type' => $storedMediaAudio['mime_type'],
                        'file_size' => $storedMediaAudio['file_size'],
                        'position' => $nextMediaPosition++,
                    ]);
                }

                $lockedBanner->fill([
                    'template' => $validated['template'],
                    'label' => $validated['label'] ?? null,
                    'title' => $validated['title'],
                    'description' => $validated['description'] ?? null,
                    'button_text' => $button['button_text'],
                    'button_url' => $button['button_url'],
                    'button_action' => $button['button_action'],
                    'highlight_text' => null,
                    'quote_text' => null,
                    'background_color' => $presentation['background_color'],
                    'text_color' => $presentation['text_color'],
                    'image_path' => null,
                    'audio_path' => null,
                    'starts_at' => $validated['starts_at'] ?? null,
                    'ends_at' => $validated['ends_at'] ?? null,
                    'position' => $validated['position'] ?? 0,
                    'updated_by' => $actor->id,
                ]);

                if (
                    $lockedBanner->is_active
                    && ($lockedBanner->ends_at === null || $lockedBanner->ends_at->greaterThan(now()))
                ) {
                    $this->assertBannerQuota(
                        $lockedBanner->owner_user_id,
                        $context['audiences'],
                        (int) $lockedBanner->id,
                        now()
                    );
                }

                $lockedBanner->save();

                $designSettings = $presentation['design_settings'];

                if (in_array(
                    $validated['template'],
                    [self::TEMPLATE_QUOTE_MOTIVATION, self::TEMPLATE_QUOTE_TWO],
                    true
                )) {
                    $retainedBackgroundId = $existingBackgroundAttachmentId !== null
                        && ! in_array($existingBackgroundAttachmentId, $allRemoveIds, true)
                        ? $existingBackgroundAttachmentId
                        : null;
                    $retainedAudioId = $existingAudioAttachmentId !== null
                        && ! in_array($existingAudioAttachmentId, $allRemoveIds, true)
                        ? $existingAudioAttachmentId
                        : null;

                    $designSettings = $this->designSettingsWithQuoteMedia(
                        $designSettings,
                        $quoteBackgroundAttachment?->id !== null
                            ? (int) $quoteBackgroundAttachment->id
                            : $retainedBackgroundId,
                        $quoteAudioAttachment?->id !== null
                            ? (int) $quoteAudioAttachment->id
                            : $retainedAudioId
                    );
                }

                $this->persistDetail(
                    $lockedBanner,
                    $presentation['content'],
                    $designSettings
                );

                $lockedBanner->targets()->delete();
                $lockedBanner->targets()->createMany(
                    array_map(
                        fn (string $audience): array => ['audience' => $audience],
                        $context['audiences']
                    )
                );

                activity('dashboard-banner')
                    ->performedOn($lockedBanner)
                    ->causedBy($actor)
                    ->withProperties([
                        'action' => 'updated',
                        'template' => $validated['template'],
                        'audiences' => $context['audiences'],
                        'owner_user_id' => $lockedBanner->owner_user_id,
                        'is_active' => $lockedBanner->is_active,
                        'button_action' => $button['button_action'],
                        'attachment_count' => (int) $lockedBanner->attachments()->count(),
                    ])
                    ->log('Banner dashboard diperbarui.');

                return [
                    'banner' => $lockedBanner->load(['targets', 'detail', 'attachments']),
                    'old_paths' => $this->deletableStoragePaths($oldPaths),
                ];
            });
        } catch (Throwable $exception) {
            $cleanupPaths = array_column($storedAttachments, 'file_path');

            foreach ([$storedMediaImage, $storedMediaAudio] as $storedMedia) {
                if ($storedMedia !== null) {
                    $cleanupPaths[] = $storedMedia['file_path'];
                }
            }

            if ($cleanupPaths !== []) {
                $this->deleteMediaPaths($cleanupPaths);
            }

            throw $exception;
        }

        if ($result['old_paths'] !== []) {
            $this->deleteMediaPaths($result['old_paths']);
        }

        return $result['banner'];
    }

    public function activate(User $actor, DashboardBanner $banner): DashboardBanner
    {
        return DB::transaction(function () use ($actor, $banner): DashboardBanner {
            $lockedBanner = DashboardBanner::query()
                ->lockForUpdate()
                ->findOrFail($banner->id);

            Gate::forUser($actor)->authorize('update', $lockedBanner);

            $audiences = $lockedBanner->targets()
                ->pluck('audience')
                ->unique()
                ->values();

            if ($audiences->isEmpty()) {
                throw new DashboardBannerException(
                    'Banner harus memiliki minimal satu audiens sebelum diaktifkan.'
                );
            }

            $now = now();

            $this->assertBannerQuota(
                $lockedBanner->owner_user_id,
                $audiences->all(),
                (int) $lockedBanner->id,
                $now
            );

            if ($lockedBanner->is_active) {
                return $lockedBanner->load(['targets', 'detail', 'attachments']);
            }

            $lockedBanner->forceFill([
                'is_active' => true,
                'updated_by' => $actor->id,
            ])->save();

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->causedBy($actor)
                ->withProperties([
                    'action' => 'activated',
                    'audiences' => $audiences->all(),
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => true,
                ])
                ->log('Banner dashboard diaktifkan.');

            return $lockedBanner->load(['targets', 'detail', 'attachments']);
        });
    }

    public function deactivate(User $actor, DashboardBanner $banner): DashboardBanner
    {
        return DB::transaction(function () use ($actor, $banner): DashboardBanner {
            $lockedBanner = DashboardBanner::query()
                ->lockForUpdate()
                ->findOrFail($banner->id);

            Gate::forUser($actor)->authorize('update', $lockedBanner);

            if (! $lockedBanner->is_active) {
                return $lockedBanner->load(['targets', 'detail', 'attachments']);
            }

            $lockedBanner->forceFill([
                'is_active' => false,
                'updated_by' => $actor->id,
            ])->save();

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->causedBy($actor)
                ->withProperties([
                    'action' => 'deactivated',
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => false,
                ])
                ->log('Banner dashboard dinonaktifkan.');

            return $lockedBanner->load(['targets', 'detail', 'attachments']);
        });
    }

    public function delete(User $actor, DashboardBanner $banner): void
    {
        Gate::forUser($actor)->authorize('delete', $banner);

        $mediaPaths = DB::transaction(function () use ($actor, $banner): array {
            $lockedBanner = DashboardBanner::query()
                ->lockForUpdate()
                ->findOrFail($banner->id);

            Gate::forUser($actor)->authorize('delete', $lockedBanner);

            $paths = array_filter([
                $lockedBanner->image_path,
                $lockedBanner->audio_path,
            ]);

            $paths = array_merge(
                $paths,
                $lockedBanner->attachments()->pluck('file_path')->all()
            );

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->causedBy($actor)
                ->withProperties([
                    'action' => 'deleted',
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => $lockedBanner->is_active,
                    'attachment_count' => $lockedBanner->attachments()->count(),
                ])
                ->log('Banner dashboard dihapus.');

            $lockedBanner->delete();

            return $this->deletableStoragePaths($paths);
        });

        if ($mediaPaths !== []) {
            $this->deleteMediaPaths($mediaPaths);
        }
    }

    public function deleteExpired(DashboardBanner $banner, \DateTimeInterface $now): bool
    {
        $result = DB::transaction(function () use ($banner, $now): ?array {
            $lockedBanner = DashboardBanner::query()
                ->with('attachments')
                ->lockForUpdate()
                ->find($banner->id);

            if (
                $lockedBanner === null
                || $lockedBanner->ends_at === null
                || $lockedBanner->ends_at->gt($now)
            ) {
                return null;
            }

            $paths = array_filter([
                $lockedBanner->image_path,
                $lockedBanner->audio_path,
            ]);

            $paths = array_merge(
                $paths,
                $lockedBanner->attachments->pluck('file_path')->all()
            );

            activity('dashboard-banner')
                ->performedOn($lockedBanner)
                ->withProperties([
                    'action' => 'expired_deleted',
                    'owner_user_id' => $lockedBanner->owner_user_id,
                    'is_active' => $lockedBanner->is_active,
                    'ends_at' => $lockedBanner->ends_at->toIso8601String(),
                    'attachment_count' => $lockedBanner->attachments->count(),
                ])
                ->log('Banner dashboard dihapus otomatis karena masa tayang berakhir.');

            $lockedBanner->delete();

            return $this->deletableStoragePaths($paths);
        });

        if ($result === null) {
            return false;
        }

        if ($result !== []) {
            $this->deleteMediaPaths($result);
        }

        return true;
    }

    /**
     * Pastikan kuota banner aktif tidak terlampaui. Kuota menghitung seluruh
     * banner aktif yang belum berakhir, termasuk yang dijadwalkan mulai di
     * masa depan.
     *
     * @param  array<int, string>  $audiences
     */
    private function assertBannerQuota(
        ?int $ownerUserId,
        array $audiences,
        ?int $ignoreBannerId,
        \DateTimeInterface $now
    ): void {
        $notEnded = static function ($query) use ($now): void {
            $query->whereNull('ends_at')
                ->orWhere('ends_at', '>', $now);
        };

        if ($ownerUserId !== null) {
            $activeOwnedCount = DashboardBanner::query()
                ->when($ignoreBannerId !== null, fn ($query) => $query->whereKeyNot($ignoreBannerId))
                ->where('owner_user_id', $ownerUserId)
                ->where('is_active', true)
                ->where($notEnded)
                ->count();

            if ($activeOwnedCount >= 2) {
                throw new DashboardBannerException(
                    'Maksimal 2 banner aktif untuk setiap anggota Tim Rilis.'
                );
            }
        }

        foreach ($audiences as $audience) {
            $activeAudienceCount = DashboardBanner::query()
                ->when($ignoreBannerId !== null, fn ($query) => $query->whereKeyNot($ignoreBannerId))
                ->where('is_active', true)
                ->where($notEnded)
                ->whereHas('targets', function ($query) use ($audience): void {
                    $query->where('audience', $audience);
                })
                ->count();

            if ($activeAudienceCount >= 5) {
                throw new DashboardBannerException(
                    "Maksimal 5 banner aktif untuk audiens {$audience}."
                );
            }
        }
    }

    /**
     * Hapus file media banner satu per satu dan catat kegagalan agar tidak
     * diam-diam meninggalkan file yatim.
     *
     * @param  array<int, string>  $paths
     */
    private function deleteMediaPaths(array $paths): void
    {
        $disk = Storage::disk('local');

        foreach ($paths as $path) {
            try {
                if ($disk->delete((string) $path)) {
                    continue;
                }

                Log::warning('File media banner gagal dihapus.', [
                    'path' => (string) $path,
                ]);
            } catch (Throwable $exception) {
                Log::warning('File media banner gagal dihapus.', [
                    'path' => (string) $path,
                    'error' => $exception->getMessage(),
                ]);
            }
        }
    }
}
