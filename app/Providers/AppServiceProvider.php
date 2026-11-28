<?php

namespace App\Providers;

use App\Interfaces\Categories\CategoriesInterface;
use App\Interfaces\Categories\CategoryUsersInterface;
use App\Interfaces\Categories\ApiCategoriesInterface;
use App\Interfaces\Documents\DocumentsInterface;
use App\Interfaces\Documents\ApiDocumentsInterface;
use App\Interfaces\Documents\ChunkedUploadsInterface;
use App\Interfaces\TextContents\TextContentsInterface;
use App\Interfaces\Users\UserApprovalInterface;
use App\Interfaces\Users\UsersInterface;
use App\Interfaces\SubscriptionPlans\SubscriptionPlansInterface;
use App\Interfaces\SubscriptionPlans\ApiSubscriptionPlansInterface;
use App\Interfaces\SubscriptionPlans\UserSubscriptionsInterface;
use App\Interfaces\Roles\RolesInterface;
use App\Interfaces\Quizzes\QuizManagementInterface;
use App\Interfaces\Quizzes\QuizAttemptsInterface;
use App\Interfaces\Quizzes\QuizBrowsingInterface;
use App\Interfaces\Quizzes\LeaderboardInterface;
use App\Interfaces\ActivityLogs\ActivityLogsInterface;
use App\Interfaces\ReadingHistory\ReadingHistoryInterface;
use App\Interfaces\AdministratorBooks\AdministratorBooksInterface;
use App\Interfaces\AdministratorBooks\AdministratorBookCategoriesInterface;
use App\Interfaces\Library\LibraryInterface;
use App\Interfaces\Contacts\ContactMessagesInterface;
use App\Interfaces\Payments\PaymentsInterface;
use App\Interfaces\Payments\StripeWebhookInterface;
use App\Interfaces\Billing\BillingInterface;
use App\Interfaces\Permissions\PermissionsInterface;
use App\Interfaces\CategoryManagement\CategoryManagementInterface;
use App\Interfaces\Health\HealthChecksInterface;
use App\Interfaces\Avatars\AvatarsInterface;
use App\Interfaces\Auth\GoogleAuthInterface;
use App\Interfaces\Auth\ApiAuthInterface;
use App\Interfaces\Backups\BackupsInterface;
use App\Models\Category;
use App\Models\Document;
use App\Models\User;
use App\Policies\CategoryPolicy;
use App\Policies\DocumentPolicy;
use App\Policies\UserPolicy;
use App\Repositories\Categories\CategoriesRepository;
use App\Repositories\Categories\CategoryUsersRepository;
use App\Repositories\Categories\ApiCategoriesRepository;
use App\Repositories\Documents\DocumentsRepository;
use App\Repositories\Documents\ApiDocumentsRepository;
use App\Repositories\Documents\ChunkedUploadsRepository;
use App\Repositories\TextContents\TextContentsRepository;
use App\Repositories\Users\UserApprovalRepository;
use App\Repositories\Users\UsersRepository;
use App\Repositories\SubscriptionPlans\SubscriptionPlansRepository;
use App\Repositories\SubscriptionPlans\ApiSubscriptionPlansRepository;
use App\Repositories\SubscriptionPlans\UserSubscriptionsRepository;
use App\Repositories\Roles\RolesRepository;
use App\Repositories\Quizzes\QuizManagementRepository;
use App\Repositories\Quizzes\QuizAttemptsRepository;
use App\Repositories\Quizzes\QuizBrowsingRepository;
use App\Repositories\Quizzes\LeaderboardRepository;
use App\Repositories\ActivityLogs\ActivityLogsRepository;
use App\Repositories\ReadingHistory\ReadingHistoryRepository;
use App\Repositories\AdministratorBooks\AdministratorBooksRepository;
use App\Repositories\AdministratorBooks\AdministratorBookCategoriesRepository;
use App\Repositories\Library\LibraryRepository;
use App\Repositories\Contacts\ContactMessagesRepository;
use App\Repositories\Payments\PaymentsRepository;
use App\Repositories\Payments\StripeWebhookRepository;
use App\Repositories\Billing\BillingRepository;
use App\Repositories\Permissions\PermissionsRepository;
use App\Repositories\CategoryManagement\CategoryManagementRepository;
use App\Repositories\Health\HealthChecksRepository;
use App\Repositories\Avatars\AvatarsRepository;
use App\Repositories\Auth\GoogleAuthRepository;
use App\Repositories\Auth\ApiAuthRepository;
use App\Repositories\Backups\BackupsRepository;
use App\Interfaces\Dashboard\DashboardInterface;
use App\Interfaces\Certificates\CertificatesInterface;
use App\Repositories\Dashboard\DashboardRepository;
use App\Repositories\Certificates\CertificatesRepository;
use App\Interfaces\Settings\UserSettingsInterface;
use App\Interfaces\Users\FrontendUsersInterface;
use App\Interfaces\Users\EmailVerificationInterface;
use App\Repositories\Settings\UserSettingsRepository;
use App\Repositories\Users\FrontendUsersRepository;
use App\Repositories\Users\EmailVerificationRepository;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register Repository and interface
        $this->app->bind(
            DocumentsInterface::class,
            DocumentsRepository::class,

        );
        $this->app->bind(ApiDocumentsInterface::class, ApiDocumentsRepository::class);
        $this->app->bind(ChunkedUploadsInterface::class, ChunkedUploadsRepository::class);

        $this->app->bind(
            CategoriesInterface::class,
            CategoriesRepository::class
        );
        $this->app->bind(CategoryUsersInterface::class, CategoryUsersRepository::class);
        $this->app->bind(ApiCategoriesInterface::class, ApiCategoriesRepository::class);

        $this->app->bind(TextContentsInterface::class, TextContentsRepository::class);
        $this->app->bind(UserApprovalInterface::class, UserApprovalRepository::class);
        $this->app->bind(UsersInterface::class, UsersRepository::class);
        $this->app->bind(SubscriptionPlansInterface::class, SubscriptionPlansRepository::class);
        $this->app->bind(ApiSubscriptionPlansInterface::class, ApiSubscriptionPlansRepository::class);
        $this->app->bind(UserSubscriptionsInterface::class, UserSubscriptionsRepository::class);
        $this->app->bind(RolesInterface::class, RolesRepository::class);
        $this->app->bind(QuizManagementInterface::class, QuizManagementRepository::class);
        $this->app->bind(QuizAttemptsInterface::class, QuizAttemptsRepository::class);
        $this->app->bind(QuizBrowsingInterface::class, QuizBrowsingRepository::class);
        $this->app->bind(LeaderboardInterface::class, LeaderboardRepository::class);
        $this->app->bind(ActivityLogsInterface::class, ActivityLogsRepository::class);
        $this->app->bind(ReadingHistoryInterface::class, ReadingHistoryRepository::class);
        $this->app->bind(AdministratorBooksInterface::class, AdministratorBooksRepository::class);
        $this->app->bind(AdministratorBookCategoriesInterface::class, AdministratorBookCategoriesRepository::class);
        $this->app->bind(LibraryInterface::class, LibraryRepository::class);
        $this->app->bind(ContactMessagesInterface::class, ContactMessagesRepository::class);
        $this->app->bind(PaymentsInterface::class, PaymentsRepository::class);
        $this->app->bind(StripeWebhookInterface::class, StripeWebhookRepository::class);
        $this->app->bind(BillingInterface::class, BillingRepository::class);
        $this->app->bind(DashboardInterface::class, DashboardRepository::class);
        $this->app->bind(CertificatesInterface::class, CertificatesRepository::class);
        $this->app->bind(UserSettingsInterface::class, UserSettingsRepository::class);
        $this->app->bind(FrontendUsersInterface::class, FrontendUsersRepository::class);
        $this->app->bind(EmailVerificationInterface::class, EmailVerificationRepository::class);
        $this->app->bind(PermissionsInterface::class, PermissionsRepository::class);
        $this->app->bind(CategoryManagementInterface::class, CategoryManagementRepository::class);
        $this->app->bind(HealthChecksInterface::class, HealthChecksRepository::class);
        $this->app->bind(AvatarsInterface::class, AvatarsRepository::class);
        $this->app->bind(GoogleAuthInterface::class, GoogleAuthRepository::class);
        $this->app->bind(ApiAuthInterface::class, ApiAuthRepository::class);
        $this->app->bind(BackupsInterface::class, BackupsRepository::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
        require_once app_path('Helpers/FilenameHelper.php');
        Gate::define('viewLogViewer', function ($user) {
            return in_array($user->email, [
                'admin@gmail.com', // replace with your actual admin email(s)
            ]);
        });

        // Implicitly grant 'Admin' role all permissions
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('Admin') || $user->hasRole('admin') || $user->hasRole('Super Admin')) {
                return true;
            }
        });

        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Document::class, DocumentPolicy::class);
        Gate::policy(User::class, UserPolicy::class);

        RateLimiter::for('backup-download', function (Request $request) {
            return Limit::perMinute(10)->by($request->user()?->id ?: $request->ip());
        });

        // Optional: general API limiter (if you use it)
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(120)->by($request->user()?->id ?: $request->ip());
        });
    }
}
