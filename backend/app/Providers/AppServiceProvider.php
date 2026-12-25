<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Attachment;
use App\Models\Feedback;
use App\Models\KnowledgeBaseArticle;
use App\Models\SupportRequest;
use App\Models\SupportRequestComment;
use App\Policies\ArticlePolicy;
use App\Policies\AttachmentPolicy;
use App\Policies\CommentPolicy;
use App\Policies\FeedbackPolicy;
use App\Policies\SupportRequestPolicy;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // The reset page lives in the Vue app, so the emailed link must point there.
        ResetPassword::createUrlUsing(fn ($user, string $token): string => rtrim((string) env('FRONTEND_URL', 'http://localhost:5173'), '/')
            .'/reset-password?'.http_build_query(['token' => $token, 'email' => $user->email]));

        Gate::policy(SupportRequest::class, SupportRequestPolicy::class);
        Gate::policy(SupportRequestComment::class, CommentPolicy::class);
        Gate::policy(Attachment::class, AttachmentPolicy::class);
        Gate::policy(Feedback::class, FeedbackPolicy::class);
        Gate::policy(KnowledgeBaseArticle::class, ArticlePolicy::class);
    }
}
