<?php

namespace App\Services\Imports;

use App\Actions\Enrollments\GrantCourseAccess;
use App\Enums\ImportRowStatus;
use App\Enums\Role;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\InstructorProfile;
use App\Models\User;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;

/**
 * Kullanıcılar: e-posta ile eşleşir. Yeni hesap doğrulanmış e-postayla ve kullanılamaz rastgele parolayla açılır
 * (kullanıcı "Parolamı unuttum" ile belirler). Mevcut hesapta yalnız ad/telefon güncellenir; rol ASLA değişmez,
 * farklı rol istenirse uyarı olarak raporlanır. E-posta yalnız "parola bağlantısı gönder" seçilirse kuyruğa alınır.
 */
class UserImporter extends Importer
{
    public function __construct(private GrantCourseAccess $grant) {}

    public function columns(): array
    {
        return [
            'name' => ['label' => 'Ad soyad', 'aliases' => ['ad', 'adı soyadı', 'isim', 'ad-soyad', 'name', 'full name', 'fullname']],
            'email' => ['label' => 'E-posta', 'aliases' => ['eposta', 'e-posta adresi', 'mail', 'email', 'e-mail', 'email address']],
            'phone' => ['label' => 'Telefon', 'aliases' => ['tel', 'cep', 'cep telefonu', 'gsm', 'phone', 'mobile']],
            'role' => ['label' => 'Rol', 'aliases' => ['role', 'yetki']],
            'courses' => ['label' => 'Kurslar', 'aliases' => ['kurs', 'kurs adresleri', 'erişim', 'courses', 'course', 'course slugs']],
        ];
    }

    public function requiredColumns(): array
    {
        return [['email']];
    }

    public function previewColumns(): array
    {
        return ['name' => __('Ad soyad'), 'email' => __('E-posta'), 'phone' => __('Telefon'), 'role' => __('Rol'), 'courses' => __('Kurs erişimi')];
    }

    public function sample(): array
    {
        return [
            ['Ad soyad', 'E-posta', 'Telefon', 'Rol', 'Kurslar'],
            [
                ['Ayşe Yılmaz', 'ayse.yilmaz@example.com', '0533 000 00 00', 'öğrenci', ''],
                ['Mehmet Demir', 'mehmet.demir@example.com', '', '', ''],
            ],
        ];
    }

    protected function analyze(array $rows, User $actor, array $context): void
    {
        $emails = collect($rows)->map(fn ($r) => mb_strtolower($r->get('email')))->filter()->unique()->values();
        $users = User::withTrashed()->with('roles')->whereIn('email', $emails)->get()->keyBy(fn ($u) => mb_strtolower($u->email));
        $slugs = collect($rows)->flatMap(fn ($r) => ImportValue::list($r->get('courses')))->unique()->values();
        $courses = Course::whereIn('type', \App\Enums\CourseType::curriculumValues())->whereIn('slug', $slugs)->get()->keyBy('slug');
        $active = Enrollment::whereIn('user_id', $users->pluck('id'))->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()))
            ->get(['user_id', 'course_id'])->map(fn ($e) => $e->user_id.':'.$e->course_id)->flip();
        $seen = [];

        foreach ($rows as $row) {
            $email = mb_strtolower($row->get('email'));
            if ($email === '') {
                $row->fail(__('E-posta boş.'));
            } elseif (mb_strlen($email) > 190 || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $row->fail(__('E-posta geçersiz: :v', ['v' => $email]));
            } elseif (isset($seen[$email])) {
                $row->fail(__('Bu e-posta dosyada iki kez geçiyor (satır :n).', ['n' => $seen[$email]]));
            }
            $seen[$email] ??= $row->line;

            $name = $row->get('name');
            $phone = $row->get('phone');
            if (mb_strlen($name) > 120) {
                $row->fail(__('Ad soyad en çok 120 karakter olabilir.'));
            }
            if (mb_strlen($phone) > 30 || ! preg_match('/^[0-9+()\s.\-]*$/', $phone)) {
                $row->fail(__('Telefon geçersiz: :v', ['v' => $phone]));
            }
            $role = $row->filled('role') ? $this->role($row->get('role')) : null;
            if ($row->filled('role') && ! $role) {
                $row->fail(__('Rol tanınmadı: :v (öğrenci, eğitmen, asistan, yönetici)', ['v' => $row->get('role')]));
            }

            $wanted = [];
            foreach (ImportValue::list($row->get('courses')) as $slug) {
                $course = $courses->get($slug);
                if ($course) {
                    $wanted[] = $course;
                } else {
                    $row->fail(__('Kurs bulunamadı: :v', ['v' => $slug]));
                }
            }

            $user = $email !== '' ? $users->get($email) : null;
            if ($user?->trashed()) {
                $row->fail(__('Bu e-posta silinmiş bir hesaba ait.'));
            }

            $grants = [];
            foreach ($wanted as $course) {
                if ($user && $active->has($user->id.':'.$course->id)) {
                    $row->warn(__('Zaten erişimi var: :c', ['c' => $course->slug]));
                } else {
                    $grants[] = $course->id;
                }
            }

            if ($user) {
                $current = Role::tryFrom((string) $user->roles->first()?->name);
                $changes = array_filter(['name' => $name, 'phone' => $phone], fn ($v, $k) => $v !== '' && $v !== (string) $user->{$k}, ARRAY_FILTER_USE_BOTH);
                if ($role && $role !== $current) {
                    $row->warn(__('Rol değiştirilmedi (mevcut: :r). Rol, kullanıcı sayfasından değiştirilir.', ['r' => $current?->label() ?? __('rolsüz')]));
                }
                $row->status = $changes || $grants ? ImportRowStatus::Update : ImportRowStatus::Unchanged;
                $row->plan = ['user' => $user, 'changes' => $changes, 'grants' => $grants];
                $shownRole = $current;
            } else {
                $role ??= Role::Student;
                if ($name === '' && $email !== '') {
                    $name = Str::before($email, '@');
                    $row->warn(__('Ad boş; e-posta adı kullanılır.'));
                }
                if ($role === Role::Admin) {
                    $row->warn(__('Yeni hesaba yönetici yetkisi verilir.'));
                }
                $row->status = ImportRowStatus::New;
                $row->plan = ['user' => null, 'attrs' => ['name' => $name, 'email' => $email, 'phone' => $phone ?: null], 'role' => $role, 'grants' => $grants];
                $shownRole = $role;
            }

            $row->cells = [
                'name' => $name ?: $user?->name, 'email' => $email, 'phone' => $phone ?: $user?->phone,
                'role' => $shownRole?->label(), 'courses' => implode(', ', array_map(fn ($c) => $c->slug, $wanted)) ?: null,
            ];
        }
    }

    private function role(string $raw): ?Role
    {
        $value = ImportValue::choice($raw, [
            Role::Student->value => ['öğrenci', 'student', 'üye', 'kursiyer'],
            Role::Instructor->value => ['eğitmen', 'instructor', 'teacher', 'öğretmen'],
            Role::Assistant->value => ['assistant', 'yardımcı'],
            Role::Admin->value => ['yönetici', 'admin', 'administrator'],
        ]);

        return $value ? Role::from($value) : null;
    }

    protected function write(array $rows, User $actor, array $context, array $options): ImportResult
    {
        $result = new ImportResult;
        $created = [];

        foreach ($rows as $row) {
            $user = $row->plan['user'];
            if (! $user) {
                $user = User::create($row->plan['attrs'] + ['password' => Str::random(64)]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $user->assignRole($row->plan['role']->value);
                if ($row->plan['role'] === Role::Instructor) {
                    InstructorProfile::create(['user_id' => $user->id, 'slug' => $this->profileSlug($user->name), 'is_public' => false]);
                }
                $created[] = $user->email;
                $result->add(__('Oluşturulan hesap'));
            } elseif ($row->plan['changes']) {
                $user->update($row->plan['changes']);
                $result->add(__('Güncellenen hesap'));
            } else {
                $result->add(__('Değişiklik olmayan hesap'));
            }

            foreach ($row->plan['grants'] as $courseId) {
                $this->grant->handle($user, $courseId);
                $result->add(__('Verilen kurs erişimi'));
            }
        }
        $this->created = $created;

        return $result;
    }

    /** @var list<string> */
    private array $created = [];

    protected function afterCommit(ImportResult $result, array $context, array $options): void
    {
        if (empty($options['send_reset'])) {
            return;
        }
        $failed = 0;
        foreach ($this->created as $email) {
            try {
                if (Password::sendResetLink(['email' => $email]) === Password::RESET_LINK_SENT) {
                    $result->add(__('Kuyruğa alınan parola bağlantısı'));
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }
        if ($failed) {
            $result->note(__(':n parola bağlantısı kuyruğa alınamadı; kullanıcı sayfasından yeniden gönderin.', ['n' => $failed]));
        }
    }

    private function profileSlug(string $name): string
    {
        $base = Str::slug($name, '-', 'tr') ?: 'egitmen';
        $slug = $base;
        for ($i = 2; InstructorProfile::where('slug', $slug)->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }
}
