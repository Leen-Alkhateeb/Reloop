<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthLocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_auth_pages_render_arabic_labels_and_help(): void
    {
        $this->post(route('preferences.update'), ['locale' => 'ar'])->assertRedirect();

        $this->get(route('login'))->assertSuccessful()
            ->assertSee('تسجيل الدخول')
            ->assertSee('المتابعة باستخدام Google');
        $this->get(route('register'))->assertSuccessful()
            ->assertSee('أنشئ حسابك')
            ->assertSee('تأكيد كلمة المرور');
        $this->get(route('password.request'))->assertSuccessful()
            ->assertSee('أدخل عنوان البريد الإلكتروني المرتبط بحسابك');
        $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'member@example.com']))
            ->assertSuccessful()
            ->assertSee('كلمة المرور الجديدة');

        $user = User::factory()->create(['role' => 'user', 'is_active' => true]);
        $user->profile()->update(['locale' => 'ar']);
        $this->actingAs($user)->get(route('verification.notice'))->assertSuccessful()
            ->assertSee('تحقق من عنوان بريدك الإلكتروني')
            ->assertSee('إعادة إرسال رسالة التحقق');
    }

    public function test_authentication_and_password_reset_errors_are_localized(): void
    {
        $this->post(route('preferences.update'), ['locale' => 'ar'])->assertRedirect();

        $this->from(route('login'))->post(route('login'), [
            'email' => 'missing@example.com',
            'password' => 'wrong-password',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->get(route('login'))->assertSee('البريد الإلكتروني أو كلمة المرور غير صحيحة');

        $this->from(route('password.request'))->post(route('password.email'), [
            'email' => 'missing@example.com',
        ])->assertRedirect(route('password.request'))->assertSessionHasErrors('email');
        $this->get(route('password.request'))->assertSee('لم نعثر على مستخدم بهذا البريد الإلكتروني');

        config()->set('services.google.client_id', null);
        config()->set('services.google.client_secret', null);
        $this->get(route('google.redirect'))->assertRedirect(route('login'))->assertSessionHasErrors('google');
        $this->get(route('login'))->assertSee('تسجيل الدخول باستخدام Google غير مُعدّ');
        $this->get(route('google.callback', ['error' => 'access_denied']))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('google');
        $this->get(route('login'))->assertSee('تم إلغاء تسجيل الدخول باستخدام Google');
    }

    public function test_unverified_accounts_receive_verification_and_cannot_access_private_pages(): void
    {
        Notification::fake();
        $this->post(route('preferences.update'), ['locale' => 'ar', 'theme' => 'dark'])->assertRedirect();

        $response = $this->post(route('register'), [
            'name' => 'Fictional New Member',
            'email' => 'new-member@example.com',
            'password' => 'Secure-test-password-2026',
            'password_confirmation' => 'Secure-test-password-2026',
        ]);
        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'new-member@example.com')->firstOrFail();
        $this->assertSame('ar', $user->profile->locale);
        $this->assertSame('dark', $user->profile->theme);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->get(route('dashboard'))->assertRedirect(route('verification.notice'));
        $this->get(route('verification.notice'))->assertSee('<html lang="ar" dir="rtl" data-theme="dark">', false);
        $this->get(route('user.profile.edit'))->assertRedirect(route('verification.notice'));
        $this->post(route('logout'))->assertRedirect(route('home'));
    }

    public function test_admin_pages_render_localized_controls_in_arabic(): void
    {
        $admin=User::factory()->create(['role'=>'admin','is_active'=>true]);
        $admin->profile()->update(['locale'=>'ar']);

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSuccessful()
            ->assertSee('لوحة التحكم')
            ->assertSee('المستخدمون والصلاحيات');
        $this->get(route('admin.inspections'))->assertSuccessful()->assertSee('الفحوصات');
        $this->get(route('admin.orders'))->assertSuccessful()->assertSee('الطلبات والمبيعات');
        $this->get(route('admin.products'))->assertSuccessful()->assertSee('الإعلانات والأجهزة');
        $this->get(route('admin.categories.index'))->assertSuccessful()->assertSee('إضافة فئة');
        $this->get(route('admin.hubs.index'))->assertSuccessful()->assertSee('مراكز التسليم');
        $this->get(route('admin.rewards'))->assertSuccessful()->assertSee('إضافة مكافأة');
        $this->get(route('admin.reports'))->assertSuccessful()->assertSee('بلاغات المجتمع');
    }
}
