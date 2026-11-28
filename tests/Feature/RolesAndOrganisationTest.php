<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\LiveClass;
use App\Models\Slider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolesAndOrganisationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function forgetGuards(): void
    {
        $this->app['auth']->forgetGuards();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    /** Each role lands on its own dashboard. */
    public function test_each_role_has_its_own_dashboard(): void
    {
        foreach ([
            'admin@lms.test' => '/admin',
            'teacher0@lms.test' => '/teacher',
            'student@lms.test' => '/my',
            'guardian1@lms.test' => '/guardian',
            'manager1@lms.test' => '/branch',
        ] as $email => $prefix) {
            $response = $this->actingAs($this->user($email))->get($user = $this->user($email)->dashboardRoute());
            $response->assertOk();
            if ($prefix !== '/admin') {
                $response->assertSee('role-dashboard')
                    ->assertSee('role-sidebar')
                    ->assertSee('role-topbar')
                    ->assertSee('role-nav-link');
            }
            $this->assertStringContainsString($prefix, $user);
            $this->forgetGuards();
        }
    }

    /** Teachers only see their own courses, students and earnings. */
    public function test_teacher_portal(): void
    {
        $teacher = $this->user('teacher0@lms.test');

        $course = $teacher->courses()->firstOrFail();

        $this->actingAs($teacher)->get(route('teacher.dashboard'))->assertOk()->assertSee('কোর্সসমূহ');
        $this->actingAs($teacher)->get(route('teacher.courses'))
            ->assertOk()
            ->assertSee($course->title);
        $this->actingAs($teacher)->get(route('teacher.students'))->assertOk();
        $this->actingAs($teacher)->get(route('teacher.earnings'))->assertOk();
        $this->actingAs($teacher)->get(route('teacher.live-classes'))->assertOk();

        // Seeded enrollments are randomised, so guarantee one student on this teacher's course.
        $learner = User::where('role', 'student')->orderBy('id')->firstOrFail();
        \App\Models\Enrollment::firstOrCreate(
            ['user_id' => $learner->id, 'course_id' => $course->id],
            ['price_paid' => $course->final_price, 'status' => 'active', 'enrolled_at' => now()->subDays(3)],
        );

        // only students enrolled in this teacher's own courses are visible
        $ownStudent = \App\Models\Enrollment::whereIn('course_id', $teacher->courses()->pluck('id'))
            ->whereHas('user', fn ($q) => $q->where('role', 'student'))
            ->firstOrFail()->user;
        $this->actingAs($teacher)->get(route('teacher.students.show', $ownStudent))->assertOk();

        $outsider = User::where('role', 'student')
            ->whereNotIn('id', \App\Models\Enrollment::whereIn('course_id', $teacher->courses()->pluck('id'))->pluck('user_id'))
            ->first();
        if ($outsider) {
            $this->actingAs($teacher)->get(route('teacher.students.show', $outsider))->assertForbidden();
        }

        // A student cannot enter the teacher portal
        $this->forgetGuards();
        $this->actingAs($ownStudent)->get(route('teacher.dashboard'))->assertForbidden();
    }

    /** Guardians can see their linked children and results only. */
    public function test_guardian_portal(): void
    {
        $guardian = $this->user('guardian1@lms.test');
        $child = $guardian->children()->firstOrFail();

        $this->actingAs($guardian)->get(route('guardian.dashboard'))->assertOk()->assertSee($child->name);
        $this->actingAs($guardian)->get(route('guardian.child', $child))->assertOk()->assertSee($child->name);

        $childIds = $guardian->children()->pluck('users.id')->all();
        $other = User::where('role', 'student')
            ->whereNotIn('id', $childIds)
            ->firstOrFail();
        $this->actingAs($guardian)->get(route('guardian.child', $other))->assertForbidden();
    }

    /** Branch manager sees only their own branch data. */
    public function test_branch_portal_is_scoped_to_branch(): void
    {
        $manager = $this->user('manager1@lms.test');
        $branch = $manager->branch;

        $this->assertNotNull($branch);

        $this->actingAs($manager)->get(route('branch.dashboard'))->assertOk()->assertSee($branch->name);
        $this->actingAs($manager)->get(route('branch.students'))->assertOk();
        $this->actingAs($manager)->get(route('branch.staff'))->assertOk();
        $this->actingAs($manager)->get(route('branch.revenue'))->assertOk();

        // manager of branch 1 must not open a student of branch 2
        $outsider = User::where('role', 'student')->where('branch_id', '!=', $branch->id)->first();
        if ($outsider) {
            $this->actingAs($manager)->get(route('branch.students.show', $outsider))->assertForbidden();
        }
    }

    /** Admin can CRUD branches, sliders and live classes. */
    public function test_admin_organisation_modules(): void
    {
        $admin = $this->user('admin@lms.test');

        // Branches
        $this->actingAs($admin)->get(route('admin.branches.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.branches.store'), [
            'name' => 'Sylhet Centre', 'code' => 'SYL-01', 'address' => 'Zindabazar, Sylhet',
            'phone' => '01711111111', 'email' => 'branch@example.test',
        ])->assertRedirect(route('admin.branches.index'));
        $this->assertDatabaseHas('branches', ['code' => 'SYL-01']);
        $branch = Branch::where('code', 'SYL-01')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.branches.update', $branch), [
            'name' => 'Sylhet Centre (Main)', 'code' => 'SYL-01',
        ])->assertRedirect(route('admin.branches.index'));
        $this->assertDatabaseHas('branches', ['code' => 'SYL-01', 'name' => 'Sylhet Centre (Main)']);
        $this->actingAs($admin)->post(route('admin.branches.toggle', $branch))->assertRedirect();
        $this->actingAs($admin)->delete(route('admin.branches.destroy', $branch))->assertRedirect();
        $this->assertNotNull(Branch::withTrashed()->where('code', 'SYL-01')->firstOrFail()->deleted_at);

        // Sliders
        $this->actingAs($admin)->get(route('admin.sliders.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.sliders.store'), [
            'title' => 'New batch announcement', 'badge' => 'HSC 2026',
            'subtitle' => 'Admission going on', 'button_text' => 'Join now',
            'button_url' => '/courses', 'theme' => 'emerald', 'sort_order' => 9, 'is_active' => 1,
        ])->assertRedirect(route('admin.sliders.index'));
        $slider = Slider::where('title', 'New batch announcement')->firstOrFail();
        $this->actingAs($admin)->post(route('admin.sliders.toggle', $slider))->assertRedirect();
        $this->assertFalse($slider->fresh()->is_active);
        $this->actingAs($admin)->delete(route('admin.sliders.destroy', $slider))->assertRedirect();
        $this->assertNotNull(Slider::withTrashed()->where('title', 'New batch announcement')->firstOrFail()->deleted_at);

        // Live classes
        $course = \App\Models\Course::firstOrFail();
        $this->actingAs($admin)->get(route('admin.live-classes.index'))->assertOk();
        $this->actingAs($admin)->post(route('admin.live-classes.store'), [
            'course_id' => $course->id, 'title' => 'Final revision class',
            'platform' => 'jitsi', 'meeting_url' => 'https://meet.jit.si/aloms-english-center-demo',
            'starts_at' => now()->addDays(120)->format('Y-m-d\TH:i'),
            'duration_minutes' => 90, 'is_published' => 1,
        ])->assertRedirect(route('admin.live-classes.index'));
        $live = LiveClass::where('title', 'Final revision class')->firstOrFail();
        $this->actingAs($admin)->put(route('admin.live-classes.update', $live), [
            'course_id' => $course->id, 'title' => 'Final revision class (moved)',
            'platform' => 'jitsi', 'meeting_url' => 'https://meet.jit.si/aloms-english-center-demo',
            'starts_at' => now()->addDays(121)->format('Y-m-d\TH:i'),
            'duration_minutes' => 90, 'is_published' => 1,
        ])->assertRedirect(route('admin.live-classes.index'));
        $this->assertDatabaseHas('live_classes', ['title' => 'Final revision class (moved)']);
    }


    /** Instructors cannot enter admin-only account, finance, or site-management routes. */
    public function test_instructors_are_denied_admin_only_routes_and_role_escalation(): void
    {
        $teacher = $this->user('teacher0@lms.test');

        foreach ([
            'admin.dashboard',
            'admin.categories.index',
            'admin.ebooks.index',
            'admin.coupons.index',
            'admin.announcements.index',
            'admin.enrollments.index',
            'admin.users.index',
            'admin.orders.index',
            'admin.reviews.index',
            'admin.settings.index',
            'admin.branches.index',
            'admin.sliders.index',
        ] as $route) {
            $this->actingAs($teacher)->get(route($route))->assertForbidden();
            $this->forgetGuards();
        }

        // A forged registration of an administrator must never create a privileged account.
        $this->actingAs($teacher)->post(route('admin.users.store'), [
            'name' => 'Injected Administrator',
            'email' => 'injected-admin@example.test',
            'role' => 'admin',
            'password' => 'StrongPassword123',
            'is_active' => 1,
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'injected-admin@example.test', 'role' => 'admin']);

        // Nor may an instructor change an existing account's role.
        $admin = $this->user('admin@lms.test');
        $this->actingAs($teacher)->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'instructor',
            'password' => '',
            'is_active' => 1,
        ])->assertForbidden();
        $this->assertSame('admin', $admin->fresh()->role);
    }

    /** Instructors can manage only the courses and exams assigned to them. */
    public function test_instructors_cannot_manage_other_teachers_courses_or_exams(): void
    {
        $teacher = $this->user('teacher0@lms.test');
        $otherTeacher = $this->user('teacher1@lms.test');
        $ownCourse = $teacher->courses()->firstOrFail();
        $otherCourse = $otherTeacher->courses()->firstOrFail();

        $this->actingAs($teacher)->get(route('admin.courses.edit', $ownCourse))->assertOk();
        $this->actingAs($teacher)->get(route('admin.courses.edit', $otherCourse))->assertForbidden();
        $this->actingAs($teacher)->put(route('admin.courses.update', $otherCourse), [
            'title' => 'Hijacked course',
            'price' => 0,
            'level' => 'beginner',
            'language' => 'English',
        ])->assertForbidden();
        $this->assertNotSame('Hijacked course', $otherCourse->fresh()->title);

        $ownExam = $ownCourse->exams()->firstOrFail();
        $otherExam = $otherCourse->exams()->firstOrFail();
        $this->actingAs($teacher)->get(route('admin.exams.edit', $ownExam))->assertOk();
        $this->actingAs($teacher)->get(route('admin.exams.edit', $otherExam))->assertForbidden();
        $this->actingAs($teacher)->delete(route('admin.exams.destroy', $otherExam))->assertForbidden();
        $this->assertDatabaseHas('exams', ['id' => $otherExam->id]);
    }

    /** Home page hero comes from the slider table. */
    public function test_home_page_renders_active_sliders(): void
    {
        $active = Slider::where('is_active', true)->firstOrFail();
        $hidden = Slider::create([
            'title' => 'Hidden marketing slide', 'theme' => 'light', 'sort_order' => 99, 'is_active' => false,
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee($active->title)
            ->assertDontSee($hidden->title);
    }

    /** Admin-only modules are closed to managers/teachers. */
    public function test_organisation_modules_are_admin_only(): void
    {
        foreach (['manager1@lms.test', 'teacher0@lms.test', 'guardian1@lms.test'] as $email) {
            $this->actingAs($this->user($email))->get(route('admin.branches.index'))->assertForbidden();
            $this->forgetGuards();
        }
    }
}
