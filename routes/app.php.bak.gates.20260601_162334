<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AurumLoginController;
use App\Http\Controllers\Auth\AurumRegisterController;
use App\Http\Controllers\App\DashboardController;
use App\Http\Controllers\Admin\MT5AdminController;

/*
| Aurum App Routes · aurumtrade.io/app/*
*/

Route::prefix('app')->group(function () {
    
    Route::get('/', function () {
        return view('app.index');
    })->name('app.index');
    
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'app' => 'Aurum Trade',
            'version' => '2.0.0-phase7',
            'timestamp' => now()->toIso8601String(),
        ]);
    })->name('app.health');
    
    // Guest
    Route::middleware('guest:aurum')->group(function () {
        Route::get('/login', [AurumLoginController::class, 'showLoginForm'])->name('app.login');
        Route::post('/login', [AurumLoginController::class, 'login'])->name('app.login.submit');
        Route::get('/register', [AurumRegisterController::class, 'showRegisterForm'])->name('app.register');
        Route::post('/register', [AurumRegisterController::class, 'register'])->name('app.register.submit');
        Route::get('/2fa/challenge', [AurumLoginController::class, 'show2FAChallenge'])->name('app.2fa.challenge');
        Route::post('/2fa/verify', [AurumLoginController::class, 'verify2FA'])->name('app.2fa.verify');
    });
    
    // Authenticated
    Route::middleware('aurum.auth')->group(function () {
        Route::post('/logout', [AurumLoginController::class, 'logout'])->name('app.logout');
        Route::get('/dashboard', [DashboardController::class, 'index'])->name('app.dashboard');
        
        Route::middleware('aurum.role:user,agent,employee')->group(function () {
            // 21 May 2026: Shared profile endpoints for both user and agent roles
            Route::get('/profile', [\App\Http\Controllers\User\UserProfileController::class, 'index'])->name('app.profile');
            Route::get('/user/profile', [\App\Http\Controllers\User\UserProfileController::class, 'index'])->name('app.user.profile');
            Route::post('/user/profile/info', [\App\Http\Controllers\User\UserProfileController::class, 'updateInfo'])->name('app.user.profile.info');
            Route::post('/user/profile/bank', [\App\Http\Controllers\User\UserProfileController::class, 'addBankAccount'])->name('app.user.profile.bank.add');
            Route::post('/user/profile/bank/{id}/delete', [\App\Http\Controllers\User\UserProfileController::class, 'deleteBankAccount'])->name('app.user.profile.bank.delete');
            Route::post('/user/profile/bank/{id}/primary', [\App\Http\Controllers\User\UserProfileController::class, 'setPrimaryBank'])->name('app.user.profile.bank.primary');
            Route::post('/user/profile/notifications', [\App\Http\Controllers\User\UserProfileController::class, 'updateNotifications'])->name('app.user.profile.notifications');
            Route::post('/user/profile/password', [\App\Http\Controllers\User\UserProfileController::class, 'changePassword'])->name('app.user.profile.password');
            Route::post('/user/profile/device/{id}/revoke', [\App\Http\Controllers\User\UserProfileController::class, 'revokeDevice'])->name('app.user.profile.device.revoke');
        });


        Route::middleware('aurum.role:user')->group(function () {
            Route::get('/user/dashboard', [DashboardController::class, 'userDashboard'])->name('app.user.dashboard');

            // PHASE E: User P2P Trading
            Route::prefix('user/p2p')->group(function () {
                Route::get('/marketplace', [\App\Http\Controllers\User\P2PUserController::class, 'marketplace'])->name('app.user.p2p.marketplace');
                Route::get('/create-offer', [\App\Http\Controllers\User\P2PUserController::class, 'createOffer'])->name('app.user.p2p.create-offer');
                Route::post('/create-offer', [\App\Http\Controllers\User\P2PUserController::class, 'storeOffer'])->name('app.user.p2p.store-offer');
                Route::post('/offers/{id}/cancel', [\App\Http\Controllers\User\P2PUserController::class, 'cancelOffer'])->name('app.user.p2p.cancel-offer');
                Route::get('/offers/{id}', [\App\Http\Controllers\User\P2PUserController::class, 'viewOffer'])->name('app.user.p2p.view-offer');
                Route::post('/offers/{id}/take', [\App\Http\Controllers\User\P2PUserController::class, 'takeOffer'])->name('app.user.p2p.take-offer');
                Route::get('/my-offers', [\App\Http\Controllers\User\P2PUserController::class, 'myOffers'])->name('app.user.p2p.my-offers');
                Route::get('/my-trades', [\App\Http\Controllers\User\P2PUserController::class, 'myTrades'])->name('app.user.p2p.my-trades');
                Route::get('/trades/{id}', [\App\Http\Controllers\User\P2PUserController::class, 'viewOffer'])->name('app.user.p2p.view-offer');
                Route::post('/trades/{id}/mark-payment', [\App\Http\Controllers\User\P2PUserController::class, 'markPayment'])->name('app.user.p2p.mark-payment');
                Route::post('/trades/{id}/release', [\App\Http\Controllers\User\P2PUserController::class, 'releaseUsc'])->name('app.user.p2p.release');
                Route::post('/trades/{id}/cancel', [\App\Http\Controllers\User\P2PUserController::class, 'cancelTrade'])->name('app.user.p2p.cancel-trade');
                Route::post('/trades/{id}/dispute', [\App\Http\Controllers\User\P2PUserController::class, 'raiseDispute'])->name('app.user.p2p.raise-dispute');
            }); // close user/p2p

            // PHASE 17: User Trading
            Route::prefix('user/trade')->group(function () {
                Route::get('/dashboard', [\App\Http\Controllers\User\UserTradeController::class, 'dashboard'])->name('app.user.trade.dashboard');
                Route::post('/submit-order', [\App\Http\Controllers\User\UserTradeController::class, 'submitOrder'])->name('app.user.trade.submit-order');
                Route::post('/orders/{id}/cancel', [\App\Http\Controllers\User\UserTradeController::class, 'cancelOrder'])->name('app.user.trade.cancel-order');
                Route::post('/settings', [\App\Http\Controllers\User\UserTradeController::class, 'updateSettings'])->name('app.user.trade.settings');
                Route::post('/trades/{id}/close', [\App\Http\Controllers\User\UserTradeController::class, 'requestClose'])->name('app.user.trade.close');
            Route::post('/trades/{id}/modify', [\App\Http\Controllers\User\UserTradeController::class, 'modifyTrade'])->name('app.user.trade.modify');
            }); // close user/trade group

            // User Signal Viewer
            Route::get('/user/signals', [\App\Http\Controllers\User\SignalsViewController::class, 'index'])->name('app.user.signals');
            Route::get('/user/signals/{id}', [\App\Http\Controllers\User\SignalsViewController::class, 'show'])->name('app.user.signals.show');
            Route::get('/user/auto-trade', [\App\Http\Controllers\User\AutoTradeViewController::class, 'index'])->name('app.user.auto-trade');
            Route::post('/user/auto-trade/toggle', [\App\Http\Controllers\User\AutoTradeViewController::class, 'toggle'])->name('app.user.auto-trade.toggle');
            Route::post('/user/auto-trade/settings', [\App\Http\Controllers\User\AutoTradeViewController::class, 'updateSettings'])->name('app.user.auto-trade.settings');
            Route::get('/user/trade-history', [\App\Http\Controllers\User\TradeHistoryController::class, 'index'])->name('app.user.trade-history');
            Route::get('/user/journal', [\App\Http\Controllers\User\JournalController::class, 'index'])->name('app.user.journal');
            Route::post('/user/journal', [\App\Http\Controllers\User\JournalController::class, 'store'])->name('app.user.journal.store');
            Route::post('/user/journal/{id}/pin', [\App\Http\Controllers\User\JournalController::class, 'togglePin'])->name('app.user.journal.pin');
            Route::post('/user/journal/{id}/delete', [\App\Http\Controllers\User\JournalController::class, 'delete'])->name('app.user.journal.delete');
            Route::get('/user/balance', [\App\Http\Controllers\User\BalanceController::class, 'index'])->name('app.user.balance');
            Route::get('/user/chart', [\App\Http\Controllers\User\ChartController::class, 'index'])->name('app.user.chart');
            Route::get('/api/user/live', [\App\Http\Controllers\Api\UserLiveController::class, 'priceAndPositions'])->name('api.user.live');
            Route::get('/api/chart/ohlc', [\App\Http\Controllers\Api\ChartDataController::class, 'ohlc'])->name('api.chart.ohlc');
            Route::get('/user/trade-history', [\App\Http\Controllers\User\TradeHistoryController::class, 'index'])->name('app.user.trade-history');

            // Notifications: available to both users and agents
            Route::middleware('aurum.role:user,agent')->group(function () {
                Route::get('/user/notifications', [\App\Http\Controllers\User\NotificationController::class, 'index'])->name('app.user.notifications');
                Route::get('/user/notifications/fetch', [\App\Http\Controllers\User\NotificationController::class, 'fetch'])->name('app.user.notifications.fetch');
                Route::post('/user/notifications/{id}/read', [\App\Http\Controllers\User\NotificationController::class, 'markRead'])->name('app.user.notifications.read');
                Route::post('/user/notifications/read-all', [\App\Http\Controllers\User\NotificationController::class, 'markAllRead'])->name('app.user.notifications.read-all');
            });

            // PHASE A: User Support Tickets
            Route::get('/user/tickets', [\App\Http\Controllers\User\UserTicketController::class, 'index'])->name('app.user.tickets');
            Route::get('/user/tickets/create', [\App\Http\Controllers\User\UserTicketController::class, 'create'])->name('app.user.tickets.create');
            Route::post('/user/tickets', [\App\Http\Controllers\User\UserTicketController::class, 'store'])->name('app.user.tickets.store');
            Route::get('/user/tickets/{id}', [\App\Http\Controllers\User\UserTicketController::class, 'show'])->name('app.user.tickets.show');
            Route::post('/user/tickets/{id}/reply', [\App\Http\Controllers\User\UserTicketController::class, 'reply'])->name('app.user.tickets.reply');
            Route::post('/user/tickets/{id}/close', [\App\Http\Controllers\User\UserTicketController::class, 'close'])->name('app.user.tickets.close');

            // PHASE D: User Reports
            Route::get('/user/reports', [\App\Http\Controllers\User\UserReportsController::class, 'index'])->name('app.user.reports');
            Route::get('/user/reports/tax', [\App\Http\Controllers\User\UserReportsController::class, 'taxStatement'])->name('app.user.reports.tax');
            Route::get('/user/reports/export/trades', [\App\Http\Controllers\User\UserReportsController::class, 'exportTrades'])->name('app.user.reports.export.trades');
        });
        
        Route::middleware('aurum.role:agent')->group(function () {
            Route::get('/agent/dashboard', [\App\Http\Controllers\Agent\AgentDashboardController::class, 'index'])->name('app.agent.dashboard');
            Route::get('/agent/referred-users', [\App\Http\Controllers\Agent\AgentDashboardController::class, 'referredUsers'])->name('app.agent.referred-users');
            Route::get('/agent/commissions', [\App\Http\Controllers\Agent\AgentDashboardController::class, 'commissions'])->name('app.agent.commissions');
            Route::post('/agent/commissions/request-payout', [\App\Http\Controllers\Agent\AgentDashboardController::class, 'requestPayout'])->name('app.agent.payout.request');
        });
        
        Route::middleware('aurum.role:employee')->group(function () {

    Route::get(
        '/employee/dashboard',
        [DashboardController::class, 'employeeDashboard']
    )->name('app.employee.dashboard');

    // Users Management
    Route::get(
        '/employee/users',
        [\App\Http\Controllers\Admin\UserManagementController::class, 'index']
    )->name('app.employee.users');

    Route::get(
        '/employee/users/create',
        [\App\Http\Controllers\Admin\UserManagementController::class, 'create']
    )->name('app.employee.users.create');

    Route::post(
        '/employee/users',
        [\App\Http\Controllers\Admin\UserManagementController::class, 'store']
    )->name('app.employee.users.store');

    Route::get(
        '/employee/users/{id}',
        [\App\Http\Controllers\Admin\UserManagementController::class, 'show']
    )->name('app.employee.users.show');

    Route::post(
        '/employee/users/{id}',
        [\App\Http\Controllers\Admin\UserManagementController::class, 'update']
    )->name('app.employee.users.update');

    Route::post(
        '/employee/users/{id}/reset-password',
        [\App\Http\Controllers\Admin\UserManagementController::class, 'resetPassword']
    )->name('app.employee.users.reset-password');
    // Agents Management
Route::get(
    '/employee/agents',
    function (\Illuminate\Http\Request $request) {

        $request->merge([
            'role' => 'agent'
        ]);

        return app(
            \App\Http\Controllers\Admin\UserManagementController::class
        )->index($request);

    }
)->name('app.employee.agents');
        Route::get(
            '/employee/agents/create',
            [\App\Http\Controllers\Admin\UserManagementController::class, 'create']
        )->name('app.employee.agents.create');

        Route::post(
            '/employee/agents',
            [\App\Http\Controllers\Admin\UserManagementController::class, 'store']
        )->name('app.employee.agents.store');

        Route::get(
            '/employee/agents/{id}',
            [\App\Http\Controllers\Admin\UserManagementController::class, 'show']
        )->name('app.employee.agents.show');

        Route::post(
            '/employee/agents/{id}',
            [\App\Http\Controllers\Admin\UserManagementController::class, 'update']
        )->name('app.employee.agents.update');

        Route::post(
            '/employee/agents/{id}/reset-password',
            [\App\Http\Controllers\Admin\UserManagementController::class, 'resetPassword']
        )->name('app.employee.agents.reset-password');

        });
        
        // ADMIN Routes
        Route::middleware('aurum.role:admin,employee')->prefix('admin')->group(function () {
            Route::get('/dashboard', [DashboardController::class, 'adminDashboard'])->name('app.admin.dashboard');

            // Phase 2.4: Pattern Strategy Registry
            Route::get('/patterns', [\App\Http\Controllers\Admin\PatternStrategyController::class, 'index'])->name('app.admin.patterns');
            Route::get('/journey-stats', [\App\Http\Controllers\Admin\JourneyStatsController::class, 'index'])->name('app.admin.journey-stats');
            Route::post('/patterns/{id}', [\App\Http\Controllers\Admin\PatternStrategyController::class, 'update'])->name('app.admin.patterns.update');
            
            // MT5 Live Trading
            Route::prefix('mt5')->group(function () {
                Route::get('/', [MT5AdminController::class, 'index'])->name('app.admin.mt5.index');
                Route::get('/live-data', [MT5AdminController::class, 'liveData'])->name('app.admin.mt5.live-data');
                Route::get('/order/new', [MT5AdminController::class, 'showOrderForm'])->name('app.admin.mt5.order.new');
                Route::post('/order/place', [MT5AdminController::class, 'placeOrder'])->name('app.admin.mt5.order.place');
                Route::get('/orders', [MT5AdminController::class, 'orders'])->name('app.admin.mt5.orders');
                Route::post('/order/{id}/cancel', [MT5AdminController::class, 'cancelOrder'])->name('app.admin.mt5.order.cancel');
                Route::post('/position/close', [MT5AdminController::class, 'closePosition'])->name('app.admin.mt5.position.close');
                Route::get('/ticks', [MT5AdminController::class, 'ticks'])->name('app.admin.mt5.ticks');
                
                // PHASE 7: Positions + History
                Route::get('/positions', [MT5AdminController::class, 'positions'])->name('app.admin.mt5.positions');
                Route::get('/positions/live-data', [MT5AdminController::class, 'positionsLiveData'])->name('app.admin.mt5.positions.live-data');
                Route::get('/history', [MT5AdminController::class, 'tradesHistory'])->name('app.admin.mt5.history');
            });

            // PHASE 8: Fees & Commissions
            Route::get('/fees', [\App\Http\Controllers\Admin\FeesController::class, 'index'])->name('app.admin.fees');
            Route::get('/commissions', [\App\Http\Controllers\Admin\FeesController::class, 'commissions'])->name('app.admin.commissions');

            // PHASE 9: Signals
            Route::get('/signals', [\App\Http\Controllers\Admin\SignalsController::class, 'index'])->name('app.admin.signals');
            Route::get('/trade-manager', [\App\Http\Controllers\Admin\TradeManagerController::class, 'index'])->name('app.admin.trade-manager');
            Route::post('/trade-manager/{id}/send', [\App\Http\Controllers\Admin\TradeManagerController::class, 'send'])->name('app.admin.trade-manager.send');
            Route::post('/trade-manager/{id}/reject', [\App\Http\Controllers\Admin\TradeManagerController::class, 'reject'])->name('app.admin.trade-manager.reject');
            Route::post('/trade-manager/settings', [\App\Http\Controllers\Admin\TradeManagerController::class, 'saveSettings'])->name('app.admin.trade-manager.settings');
            Route::post('/trade-manager/auto-trade', [\App\Http\Controllers\Admin\TradeManagerController::class, 'toggleAutoTrade'])->name('app.admin.trade-manager.auto-trade');
            Route::post('/trade-manager/group-mode', [\App\Http\Controllers\Admin\TradeManagerController::class, 'toggleGroupMode'])->name('app.admin.trade-manager.group-mode');
            Route::get('/trade-brain', [\App\Http\Controllers\Admin\TradeBrainController::class, 'index'])->name('app.admin.trade-brain');
            Route::post('/signals/generate', [\App\Http\Controllers\Admin\SignalsController::class, 'generate'])->name('app.admin.signals.generate');
            Route::post('/signals/{id}/approve', [\App\Http\Controllers\Admin\SignalsController::class, 'approve'])->name('app.admin.signals.approve');
            Route::post('/signals/{id}/reject', [\App\Http\Controllers\Admin\SignalsController::class, 'reject'])->name('app.admin.signals.reject');
            Route::get('/signals/{id}', [\App\Http\Controllers\Admin\SignalsController::class, 'show'])->name('app.admin.signals.show');

            // PHASE 10: Pool Management

            // PHASE 11: Wallet System
            Route::get('/wallets', [\App\Http\Controllers\Admin\WalletController::class, 'index'])->name('app.admin.wallets');
            Route::get('/wallets/{id}', [\App\Http\Controllers\Admin\WalletController::class, 'show'])->name('app.admin.wallets.show');
            Route::post('/wallets/{id}/credit', [\App\Http\Controllers\Admin\WalletController::class, 'credit'])->name('app.admin.wallets.credit');
            Route::post('/wallets/{id}/debit', [\App\Http\Controllers\Admin\WalletController::class, 'debit'])->name('app.admin.wallets.debit');
            Route::get('/deposits', [\App\Http\Controllers\Admin\WalletController::class, 'deposits'])->name('app.admin.deposits');
            Route::post('/deposits/{id}/approve', [\App\Http\Controllers\Admin\WalletController::class, 'approveDeposit'])->name('app.admin.deposits.approve');
            Route::post('/deposits/{id}/reject', [\App\Http\Controllers\Admin\WalletController::class, 'rejectDeposit'])->name('app.admin.deposits.reject');
            Route::get('/withdrawals', [\App\Http\Controllers\Admin\WalletController::class, 'withdrawals'])->name('app.admin.withdrawals');

            // PHASE 12: KYC Review
            Route::get('/kyc', [\App\Http\Controllers\Admin\KYCController::class, 'index'])->name('app.admin.kyc');
            Route::get('/kyc/{id}', [\App\Http\Controllers\Admin\KYCController::class, 'show'])->name('app.admin.kyc.show');
            Route::post('/kyc/{id}/approve', [\App\Http\Controllers\Admin\KYCController::class, 'approve'])->name('app.admin.kyc.approve');
            Route::post('/kyc/{id}/reject', [\App\Http\Controllers\Admin\KYCController::class, 'reject'])->name('app.admin.kyc.reject');
            Route::post('/kyc/create-test', [\App\Http\Controllers\Admin\KYCController::class, 'createTest'])->name('app.admin.kyc.create-test');

            // PHASE 13: TDS Management
            Route::get('/tds', [\App\Http\Controllers\Admin\TDSController::class, 'index'])->name('app.admin.tds');
            Route::get('/tds/{id}', [\App\Http\Controllers\Admin\TDSController::class, 'show'])->name('app.admin.tds.show');
            Route::post('/tds/{id}/mark-paid', [\App\Http\Controllers\Admin\TDSController::class, 'markPaid'])->name('app.admin.tds.mark-paid');
            Route::post('/tds/create-test', [\App\Http\Controllers\Admin\TDSController::class, 'createTest'])->name('app.admin.tds.create-test');

            // PHASE 16: P2P Trading
            Route::get('/p2p', [\App\Http\Controllers\Admin\P2PController::class, 'index'])->name('app.admin.p2p');
            Route::get('/p2p/offers', [\App\Http\Controllers\Admin\P2PController::class, 'offers'])->name('app.admin.p2p.offers');
            Route::get('/p2p/trades', [\App\Http\Controllers\Admin\P2PController::class, 'trades'])->name('app.admin.p2p.trades');
            Route::get('/p2p/trades/{id}', [\App\Http\Controllers\Admin\P2PController::class, 'showTrade'])->name('app.admin.p2p.trade-detail');
            Route::get('/p2p/disputes', [\App\Http\Controllers\Admin\P2PController::class, 'disputes'])->name('app.admin.p2p.disputes');
            Route::get('/p2p/reputation', [\App\Http\Controllers\Admin\P2PController::class, 'reputation'])->name('app.admin.p2p.reputation');
            Route::get('/p2p/disputes/{id}', [\App\Http\Controllers\Admin\P2PController::class, 'showDispute'])->name('app.admin.p2p.dispute-detail');
            Route::post('/p2p/disputes/{id}/resolve', [\App\Http\Controllers\Admin\P2PController::class, 'resolveDispute'])->name('app.admin.p2p.dispute.resolve');
            Route::post('/p2p/raise-test-dispute', [\App\Http\Controllers\Admin\P2PController::class, 'raiseTestDispute'])->name('app.admin.p2p.raise-test-dispute');
            Route::post('/p2p/create-test-offer', [\App\Http\Controllers\Admin\P2PController::class, 'createTestOffer'])->name('app.admin.p2p.create-test');

            // PHASE 16+: Settings Management
            Route::get('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'index'])->name('app.admin.settings');
            Route::post('/settings', [\App\Http\Controllers\Admin\SettingsController::class, 'update'])->name('app.admin.settings.update');

            // PHASE 17: User Trade Approval Queue
            Route::get('/user-trades', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'queue'])->name('app.admin.user-trades');
            Route::post('/user-trades/{id}/approve', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'approve'])->name('app.admin.user-trades.approve');
            Route::post('/user-trades/{id}/reject', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'reject'])->name('app.admin.user-trades.reject');
            Route::post('/user-trades/{id}/mark-executed', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'markExecuted'])->name('app.admin.user-trades.mark-executed');
            Route::post('/user-trades/toggle-auto', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'toggleAutoApprove'])->name('app.admin.user-trades.toggle-auto');
            Route::get('/user-trades/audit', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'audit'])->name('app.admin.user-trades.audit');
            Route::post('/user-trades/virtual/{id}/force-close', [\App\Http\Controllers\Admin\UserTradeApprovalController::class, 'forceClose'])->name('app.admin.user-trades.force-close');

            // PHASE F: Audit Logs
            Route::get('/audit', [\App\Http\Controllers\Admin\AuditController::class, 'index'])->name('app.admin.audit');
            Route::get('/audit/{id}', [\App\Http\Controllers\Admin\AuditController::class, 'show'])->name('app.admin.audit.show');

            // Pattern Learning
            Route::get('/learning', [\App\Http\Controllers\Admin\PatternLearningController::class, 'index'])->name('app.admin.learning');
            Route::post('/learning/patterns/{id}/update', [\App\Http\Controllers\Admin\PatternLearningController::class, 'updatePattern'])->name('app.admin.learning.update');
            Route::get('/learning/context/{id}', [\App\Http\Controllers\Admin\PatternLearningController::class, 'contextDetail'])->name('app.admin.learning.context');

            // Auto-Trade Signal Distribution
            Route::post('/signals/{id}/distribute', [\App\Http\Controllers\Admin\SignalsController::class, 'distribute'])->name('app.admin.signals.distribute');

            // System Monitoring
            Route::get('/monitor', [\App\Http\Controllers\Admin\SystemMonitorController::class, 'index'])->name('app.admin.monitor');
            Route::get('/monitor/live', [\App\Http\Controllers\Admin\SystemMonitorController::class, 'liveStats'])->name('app.admin.monitor.live');
            Route::post('/monitor/snapshot', [\App\Http\Controllers\Admin\SystemMonitorController::class, 'snapshot'])->name('app.admin.monitor.snapshot');
            Route::post('/monitor/alerts/{id}/resolve', [\App\Http\Controllers\Admin\SystemMonitorController::class, 'resolveAlert'])->name('app.admin.monitor.resolve-alert');

            // Advanced Analytics
            Route::get('/analytics', [\App\Http\Controllers\Admin\AnalyticsController::class, 'index'])->name('app.admin.analytics');

            // Trader Leaderboard
            Route::get('/leaderboard', [\App\Http\Controllers\Admin\LeaderboardController::class, 'index'])->name('app.admin.leaderboard');

            // Signal Journal
            Route::get('/signal-journal', [\App\Http\Controllers\Admin\SignalJournalController::class, 'index'])->name('app.admin.signal-journal');
            Route::get('/signal-journal/{id}', [\App\Http\Controllers\Admin\SignalJournalController::class, 'show'])->name('app.admin.signal-journal.show');
            Route::get('/signal-readiness', [\App\Http\Controllers\Admin\SignalReadinessController::class, 'index'])->name('app.admin.signal-readiness');
            Route::get('/signal-groups', [\App\Http\Controllers\Admin\SignalGroupController::class, 'index'])->name('app.admin.signal-groups');
            Route::get('/signal-learning', [\App\Http\Controllers\Admin\LearningController::class, 'index'])->name('app.admin.signal-learning');
            Route::post('/signal-learning/run', [\App\Http\Controllers\Admin\LearningController::class, 'run'])->name('app.admin.signal-learning.run');

            // Error Logs
            Route::get('/error-logs', [\App\Http\Controllers\Admin\ErrorLogController::class, 'index'])->name('app.admin.error-logs');
            Route::get('/error-logs/{id}', [\App\Http\Controllers\Admin\ErrorLogController::class, 'show'])->name('app.admin.error-logs.show');
            Route::post('/error-logs/clear', [\App\Http\Controllers\Admin\ErrorLogController::class, 'clearLogs'])->name('app.admin.error-logs.clear');

            // Backups
            Route::get('/backups', [\App\Http\Controllers\Admin\BackupController::class, 'index'])->name('app.admin.backups');
            Route::post('/backups/create', [\App\Http\Controllers\Admin\BackupController::class, 'create'])->name('app.admin.backups.create');
            Route::get('/backups/{id}/download', [\App\Http\Controllers\Admin\BackupController::class, 'download'])->name('app.admin.backups.download');
            Route::post('/backups/{id}/delete', [\App\Http\Controllers\Admin\BackupController::class, 'delete'])->name('app.admin.backups.delete');
            Route::post('/backups/cleanup', [\App\Http\Controllers\Admin\BackupController::class, 'cleanup'])->name('app.admin.backups.cleanup');

            // Suspicious Activity
            Route::get('/security', [\App\Http\Controllers\Admin\SuspiciousActivityController::class, 'index'])->name('app.admin.security');
            Route::post('/security/{id}/review', [\App\Http\Controllers\Admin\SuspiciousActivityController::class, 'review'])->name('app.admin.security.review');
            Route::post('/security/user/{id}/unpause', [\App\Http\Controllers\Admin\SuspiciousActivityController::class, 'unpauseUser'])->name('app.admin.security.unpause');

            // Pool Trades (Pool 2.0)
            Route::get('/pool-trades', [\App\Http\Controllers\Admin\PoolTradeController::class, 'index'])->name('app.admin.pool-trades');
            Route::get('/pool-trades/place', [\App\Http\Controllers\Admin\PoolTradeController::class, 'placeForm'])->name('app.admin.pool-trades.place');
            Route::post('/pool-trades/place', [\App\Http\Controllers\Admin\PoolTradeController::class, 'placeManual'])->name('app.admin.pool-trades.place-manual');
            Route::get('/pool-trades/exit-requests', [\App\Http\Controllers\Admin\PoolTradeController::class, 'exitRequests'])->name('app.admin.pool-trades.exit-requests');
            Route::post('/pool-trades/exit-requests/{id}/buyout', [\App\Http\Controllers\Admin\PoolTradeController::class, 'buyOut'])->name('app.admin.pool-trades.buyout');
            Route::post('/pool-trades/exit-requests/{id}/deny', [\App\Http\Controllers\Admin\PoolTradeController::class, 'denyExit'])->name('app.admin.pool-trades.deny-exit');
            Route::get('/pool-trades/{id}', [\App\Http\Controllers\Admin\PoolTradeController::class, 'show'])->name('app.admin.pool-trades.show');
            Route::post('/pool-trades/{id}/approve', [\App\Http\Controllers\Admin\PoolTradeController::class, 'approve'])->name('app.admin.pool-trades.approve');
            Route::post('/pool-trades/{id}/reject', [\App\Http\Controllers\Admin\PoolTradeController::class, 'reject'])->name('app.admin.pool-trades.reject');
            Route::post('/pool-trades/{id}/mark-executed', [\App\Http\Controllers\Admin\PoolTradeController::class, 'markExecuted'])->name('app.admin.pool-trades.mark-executed');
            Route::post('/pool-trades/{id}/close', [\App\Http\Controllers\Admin\PoolTradeController::class, 'closeManual'])->name('app.admin.pool-trades.close');

            // PHASE A: Admin Support Tickets
            Route::get('/support', [\App\Http\Controllers\Admin\SupportController::class, 'index'])->name('app.admin.support');
            Route::get('/support/{id}', [\App\Http\Controllers\Admin\SupportController::class, 'show'])->name('app.admin.support.show');
            Route::post('/support/{id}/reply', [\App\Http\Controllers\Admin\SupportController::class, 'reply'])->name('app.admin.support.reply');
            Route::post('/support/{id}/status', [\App\Http\Controllers\Admin\SupportController::class, 'updateStatus'])->name('app.admin.support.status');

            // PHASE D: Reports & Analytics
            Route::get('/reports', [\App\Http\Controllers\Admin\ReportsController::class, 'index'])->name('app.admin.reports');
            Route::get('/reports/export/trades', [\App\Http\Controllers\Admin\ReportsController::class, 'exportTrades'])->name('app.admin.reports.export.trades');
            Route::get('/reports/export/tickets', [\App\Http\Controllers\Admin\ReportsController::class, 'exportTickets'])->name('app.admin.reports.export.tickets');
            Route::get('/reports/export/tds', [\App\Http\Controllers\Admin\ReportsController::class, 'exportTDS'])->name('app.admin.reports.export.tds');

            // User Management (admin creates agents/employees/admins)
            Route::get('/users', [\App\Http\Controllers\Admin\UserManagementController::class, 'index'])->name('app.admin.users');
            Route::get('/users/create', [\App\Http\Controllers\Admin\UserManagementController::class, 'create'])->name('app.admin.users.create');
            Route::post('/users', [\App\Http\Controllers\Admin\UserManagementController::class, 'store'])->name('app.admin.users.store');
            Route::get('/users/{id}', [\App\Http\Controllers\Admin\UserManagementController::class, 'show'])->name('app.admin.users.show');
            Route::post('/users/{id}', [\App\Http\Controllers\Admin\UserManagementController::class, 'update'])->name('app.admin.users.update');
            Route::post('/users/{id}/reset-password', [\App\Http\Controllers\Admin\UserManagementController::class, 'resetPassword'])->name('app.admin.users.reset-password');

            // Agent Payouts
            Route::get('/payouts', [\App\Http\Controllers\Admin\AgentPayoutController::class, 'index'])->name('app.admin.payouts');
            Route::get('/payouts/{id}', [\App\Http\Controllers\Admin\AgentPayoutController::class, 'show'])->name('app.admin.payouts.show');
            Route::post('/payouts/{id}/approve', [\App\Http\Controllers\Admin\AgentPayoutController::class, 'approve'])->name('app.admin.payouts.approve');
            Route::post('/payouts/{id}/reject', [\App\Http\Controllers\Admin\AgentPayoutController::class, 'reject'])->name('app.admin.payouts.reject');

            // PHASE 12: KYC Review
            Route::get('/kyc', [\App\Http\Controllers\Admin\KYCController::class, 'index'])->name('app.admin.kyc');
            Route::get('/kyc/{id}', [\App\Http\Controllers\Admin\KYCController::class, 'show'])->name('app.admin.kyc.show');
            Route::post('/kyc/{id}/approve', [\App\Http\Controllers\Admin\KYCController::class, 'approve'])->name('app.admin.kyc.approve');
            Route::post('/kyc/{id}/reject', [\App\Http\Controllers\Admin\KYCController::class, 'reject'])->name('app.admin.kyc.reject');
            Route::post('/kyc/create-test', [\App\Http\Controllers\Admin\KYCController::class, 'createTest'])->name('app.admin.kyc.create-test');
        });
    });
});
