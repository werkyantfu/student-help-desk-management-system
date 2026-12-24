<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Attachment;
use App\Models\Feedback;
use App\Models\KnowledgeBaseArticle;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Policies\AttachmentPolicy;
use App\Policies\ArticlePolicy;
use App\Policies\CommentPolicy;
use App\Policies\FeedbackPolicy;
use App\Policies\TicketPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Ticket::class,        TicketPolicy::class);
        Gate::policy(TicketComment::class,  CommentPolicy::class);
        Gate::policy(Attachment::class,    AttachmentPolicy::class);
        Gate::policy(Feedback::class,      FeedbackPolicy::class);
        Gate::policy(KnowledgeBaseArticle::class, ArticlePolicy::class);
    }
}
