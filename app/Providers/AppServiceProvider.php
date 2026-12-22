<?php

namespace App\Providers;

use App\Cms\Models\BlogPost;
use App\Cms\Models\Faq;
use App\Cms\Models\JobApplication;
use App\Cms\Models\JobPosting;
use App\Cms\Models\MarketTrendSnapshot;
use App\Cms\Models\Page;
use App\Cms\Models\Service;
use App\Core\Models\Inquiry;
use App\Core\Models\InquiryNote;
use App\Core\Models\Property;
use App\Core\Models\Setting;
use App\Core\Models\User;
use App\Crm\Accounting\Models\CrmInvoice;
use App\Crm\Accounting\Models\CrmLedgerEntry;
use App\Crm\Accounting\Models\CrmPayment;
use App\Crm\Accounting\Models\OwnerStatement;
use App\Crm\Contacts\Models\CrmContact;
use App\Crm\Contacts\Models\CrmTask;
use App\Crm\Contacts\Models\RentalApplication;
use App\Crm\Esign\Models\CrmEsignEnvelope;
use App\Crm\Leasing\Models\CrmManagersLog;
use App\Crm\Leasing\Models\CrmUnit;
use App\Crm\Leasing\Models\Lease;
use App\Crm\Leasing\Models\WorkOrder;
use App\Crm\Mailbox\Models\CrmMailAccount;
use App\Crm\Mailbox\Models\CrmMailMessage;
use App\Crm\Mailbox\Models\CrmMailThread;
use App\Crm\Policies\CrmDocumentPolicy;
use App\Crm\Policies\CrmTransactionPolicy;
use App\Crm\Policies\OwnerStatementPolicy;
use App\Crm\Policies\WorkOrderPolicy;
use App\Crm\Transactions\Models\ChecklistTemplate;
use App\Crm\Transactions\Models\CrmClause;
use App\Crm\Transactions\Models\CrmDocument;
use App\Crm\Transactions\Models\CrmFormPacket;
use App\Crm\Transactions\Models\CrmFormTemplate;
use App\Crm\Transactions\Models\CrmTransaction;
use App\Crm\Transactions\Models\TransactionChecklistItem;
use App\Website\Ddf\Models\DdfLead;
use App\Website\Ddf\Models\DdfProperty;
use App\Website\Ddf\Models\DdfSyncRun;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(CrmDocument::class, CrmDocumentPolicy::class);
        Gate::policy(CrmTransaction::class, CrmTransactionPolicy::class);
        Gate::policy(WorkOrder::class, WorkOrderPolicy::class);
        Gate::policy(OwnerStatement::class, OwnerStatementPolicy::class);

        // Preserve backwards-compatibility for existing database polymorphic *_type columns
        // while keeping current domain FQCNs as the primary morph class values.
        Relation::morphMap([
            User::class => User::class,
            'App\\Models\\User' => User::class,
            Property::class => Property::class,
            'App\\Models\\Property' => Property::class,
            Inquiry::class => Inquiry::class,
            'App\\Models\\Inquiry' => Inquiry::class,
            CrmContact::class => CrmContact::class,
            'App\\Models\\Crm\\CrmContact' => CrmContact::class,
            RentalApplication::class => RentalApplication::class,
            'App\\Models\\Crm\\RentalApplication' => RentalApplication::class,
            CrmTask::class => CrmTask::class,
            'App\\Models\\Crm\\CrmTask' => CrmTask::class,
            CrmUnit::class => CrmUnit::class,
            'App\\Models\\Crm\\CrmUnit' => CrmUnit::class,
            Lease::class => Lease::class,
            'App\\Models\\Crm\\Lease' => Lease::class,
            WorkOrder::class => WorkOrder::class,
            'App\\Models\\Crm\\WorkOrder' => WorkOrder::class,
            CrmInvoice::class => CrmInvoice::class,
            'App\\Models\\Crm\\CrmInvoice' => CrmInvoice::class,
            CrmPayment::class => CrmPayment::class,
            'App\\Models\\Crm\\CrmPayment' => CrmPayment::class,
            OwnerStatement::class => OwnerStatement::class,
            'App\\Models\\Crm\\OwnerStatement' => OwnerStatement::class,
            CrmTransaction::class => CrmTransaction::class,
            'App\\Models\\Crm\\CrmTransaction' => CrmTransaction::class,
            CrmDocument::class => CrmDocument::class,
            'App\\Models\\Crm\\CrmDocument' => CrmDocument::class,
            CrmFormTemplate::class => CrmFormTemplate::class,
            'App\\Models\\Crm\\CrmFormTemplate' => CrmFormTemplate::class,
            CrmFormPacket::class => CrmFormPacket::class,
            'App\\Models\\Crm\\CrmFormPacket' => CrmFormPacket::class,
            CrmEsignEnvelope::class => CrmEsignEnvelope::class,
            'App\\Models\\Crm\\CrmEsignEnvelope' => CrmEsignEnvelope::class,
            CrmMailThread::class => CrmMailThread::class,
            'App\\Models\\Crm\\CrmMailThread' => CrmMailThread::class,
            CrmMailMessage::class => CrmMailMessage::class,
            'App\\Models\\Crm\\CrmMailMessage' => CrmMailMessage::class,
            CrmMailAccount::class => CrmMailAccount::class,
            'App\\Models\\Crm\\CrmMailAccount' => CrmMailAccount::class,
            CrmManagersLog::class => CrmManagersLog::class,
            'App\\Models\\Crm\\CrmManagersLog' => CrmManagersLog::class,
            CrmLedgerEntry::class => CrmLedgerEntry::class,
            'App\\Models\\Crm\\CrmLedgerEntry' => CrmLedgerEntry::class,
            CrmClause::class => CrmClause::class,
            'App\\Models\\Crm\\CrmClause' => CrmClause::class,
            ChecklistTemplate::class => ChecklistTemplate::class,
            'App\\Models\\Crm\\ChecklistTemplate' => ChecklistTemplate::class,
            TransactionChecklistItem::class => TransactionChecklistItem::class,
            'App\\Models\\Crm\\TransactionChecklistItem' => TransactionChecklistItem::class,
            Setting::class => Setting::class,
            'App\\Models\\Setting' => Setting::class,
            InquiryNote::class => InquiryNote::class,
            'App\\Models\\InquiryNote' => InquiryNote::class,
            JobPosting::class => JobPosting::class,
            'App\\Models\\JobPosting' => JobPosting::class,
            MarketTrendSnapshot::class => MarketTrendSnapshot::class,
            JobApplication::class => JobApplication::class,
            'App\\Models\\JobApplication' => JobApplication::class,
            BlogPost::class => BlogPost::class,
            'App\\Models\\BlogPost' => BlogPost::class,
            Page::class => Page::class,
            'App\\Models\\Page' => Page::class,
            Service::class => Service::class,
            'App\\Models\\Service' => Service::class,
            Faq::class => Faq::class,
            'App\\Models\\Faq' => Faq::class,
            DdfProperty::class => DdfProperty::class,
            'App\\Models\\Ddf\\DdfProperty' => DdfProperty::class,
            DdfLead::class => DdfLead::class,
            'App\\Models\\Ddf\\DdfLead' => DdfLead::class,
            DdfSyncRun::class => DdfSyncRun::class,
            'App\\Models\\Ddf\\DdfSyncRun' => DdfSyncRun::class,
        ]);

        $this->app->singleton('housing365.shared_settings', function (): array {
            try {
                return Schema::hasTable('settings')
                    ? Setting::pluck('value', 'key')->toArray()
                    : [];
            } catch (\Throwable) {
                return [];
            }
        });

        $resetSharedSettings = static function (): void {
            app()->forgetInstance('housing365.shared_settings');
        };
        Setting::saved($resetSharedSettings);
        Setting::deleted($resetSharedSettings);

        View::composer('*', function ($view): void {
            if (! array_key_exists('settings', $view->getData())) {
                $view->with('settings', app('housing365.shared_settings'));
            }
        });
    }
}
