<?php

namespace Tests\Feature;

use Tests\TestCase;

class LegacyTeacherRoutesTest extends TestCase
{
    public function test_legacy_admin_teachers_url_redirects_to_the_shared_instructor_list(): void
    {
        $this->withoutMiddleware();

        $this->get('/admin/teachers')
            ->assertRedirect('/admin/students?role=instructor');
    }

    public function test_legacy_admin_instructors_url_redirects_to_the_shared_instructor_list(): void
    {
        $this->withoutMiddleware();

        $this->get('/admin/instructors')
            ->assertRedirect('/admin/students?role=instructor');
    }
}
