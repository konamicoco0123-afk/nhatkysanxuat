<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response
            ->assertStatus(200)
            ->assertSee('Nhật ký sản xuất nông nghiệp điện tử')
            ->assertSee('Truy xuất nguồn gốc');
    }

    public function test_login_page_uses_vietnamese_labels(): void
    {
        $this->get('/login')
            ->assertStatus(200)
            ->assertSee('Đăng nhập')
            ->assertSee('Mật khẩu');
    }
}
