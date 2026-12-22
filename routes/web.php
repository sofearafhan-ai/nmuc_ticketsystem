<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\SuperAdminController;
use App\Http\Controllers\GuestTicketController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Auth\MicrosoftAuthController;
use App\Http\Controllers\Admin\EquipmentInspectionController;

Route::get('/auth/microsoft', [MicrosoftAuthController::class, 'redirectToMicrosoft'])->name('login.microsoft');
Route::get('/auth/microsoft/callback', [MicrosoftAuthController::class, 'handleMicrosoftCallback']);

Route::get('/guest/tickets/create', [GuestTicketController::class, 'create'])->name('guest.tickets.create');
Route::post('/guest/tickets', [GuestTicketController::class, 'store'])->name('guest.tickets.store');

Route::post('/helpdesk/sync-emails-ajax', function () {
    if (Cache::add('helpdesk_email_sync_lock', true, 15)) {
        try {
            Artisan::call('helpdesk:sync-emails');
        } finally {
            Cache::forget('helpdesk_email_sync_lock');
        }
    }

    return response()->json(['status' => 'synced']);
})->middleware('auth')->name('helpdesk.sync.ajax');

Route::middleware(['guest'])->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.post');
});

Route::middleware(['auth'])->group(function () {

    Route::get('/', function () {
        $user = Auth::user();

        if ($user->role === 'Super Admin') {
            return redirect()->route('superadmin.dashboard');
        } elseif ($user->role === 'Admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->route('messages.index');
    });

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('notifications.read');
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead'])->name('notifications.readAll');

    // ==========================================
    // ROUTE USER / AUTHENTICATION USER
    // ==========================================
    Route::middleware(['role:Authentication User'])->prefix('user')->group(function () {
        
        Route::get('/messages', [UserController::class, 'messagesIndex'])->name('messages.index');
        Route::post('/messages/{ticketId}/reply', [UserController::class, 'messagesReply'])->name('messages.reply');

        Route::get('/tickets', [UserController::class, 'ticketsIndex'])->name('tickets.index');
        Route::get('/tickets/export', [UserController::class, 'export'])->name('tickets.export');

        Route::get('/tickets/create', [UserController::class, 'ticketsCreate'])->name('tickets.create');
        Route::post('/tickets', [UserController::class, 'ticketsStore'])->name('tickets.store');
        Route::delete('/tickets/{id}', [UserController::class, 'destroyTicket'])->name('tickets.destroy');
    });

    // Route Admin 
    Route::middleware(['role:Admin,Super Admin'])->group(function () {
        Route::get('/admin/dashboard', [AdminController::class, 'dashboard'])->name('admin.dashboard');

        Route::get('/admin/tickets/export', [AdminController::class, 'exportTickets'])->name('admin.tickets.export');

        Route::get('/admin/tickets', [AdminController::class, 'tickets'])->name('admin.tickets.index');
        Route::get('/admin/tickets/create', [AdminController::class, 'createTicket'])->name('admin.tickets.create');
        Route::get('/admin/tickets/{id}/edit', [AdminController::class, 'editTicket'])->name('admin.tickets.edit');
        Route::put('/admin/tickets/{id}', [AdminController::class, 'updateTicket'])->name('admin.tickets.update');
        Route::post('/admin/tickets', [AdminController::class, 'storeTicket'])->name('admin.tickets.store');
        Route::delete('/admin/tickets/{id}', [AdminController::class, 'destroyTicket'])->name('admin.tickets.destroy');

        Route::post('/power-automate/ticket-status', [AdminController::class, 'updateStatusFromPowerAutomate']);

        Route::get('/admin/messages', [AdminController::class, 'messages'])->name('admin.messages.index');
        Route::get('/admin/messages/{ticketId}', [AdminController::class, 'showConversation'])->name('admin.messages.show');
        Route::post('/admin/messages/{ticketId}', [AdminController::class, 'replyMessage'])->name('admin.messages.reply');

        Route::get('/admin/my-messages', [AdminController::class, 'myMessages'])->name('admin.my-messages.index');
        Route::post('/admin/my-messages/{ticketId}', [AdminController::class, 'replyMyMessage'])->name('admin.my-messages.reply');
                
        Route::get('/admin/inventory', [AdminController::class, 'inventory'])->name('admin.inventory.index');

        Route::get('/admin/inventory/export', [AdminController::class, 'exportInventory'])->name('admin.inventory.export');

        Route::get('/admin/inventory/create', [AdminController::class, 'createInventory'])->name('admin.inventory.create');
        Route::post('/admin/inventory', [AdminController::class, 'storeInventory'])->name('admin.inventory.store');
        Route::get('/admin/inventory/{id}/edit', [AdminController::class, 'editInventory'])->name('admin.inventory.edit');
        Route::put('/admin/inventory/{id}', [AdminController::class, 'updateInventory'])->name('admin.inventory.update');
        Route::delete('/admin/inventory/{id}', [AdminController::class, 'destroyInventory'])->name('admin.inventory.destroy');
        Route::delete('/admin/inventory/{id}/attachment', [AdminController::class, 'deleteAttachment'])->name('admin.inventory.delete-attachment');

       Route::get('/admin/inspections', [EquipmentInspectionController::class, 'index'])->name('admin.inspections.index');
       Route::post('/admin/inspections', [EquipmentInspectionController::class, 'store'])->name('admin.inspections.store');
       Route::get('/admin/inspections/list', [EquipmentInspectionController::class, 'list'])->name('admin.inspections.list');
       Route::get('/admin/inspections/{id}', [EquipmentInspectionController::class, 'show'])->name('admin.inspections.show');
       Route::delete('/admin/inspections/{id}', [EquipmentInspectionController::class, 'destroy'])->name('admin.inspections.destroy');
       Route::get('/admin/inspections/export/list', [EquipmentInspectionController::class, 'exportList'])->name('admin.inspections.export.list');
       Route::get('/admin/inspections/{id}/export', [EquipmentInspectionController::class, 'exportSingle'])->name('admin.inspections.export.single');
       Route::post('/admin/inspections/{id}/check', [EquipmentInspectionController::class, 'updateCheck'])->name('admin.inspections.check');
       Route::post('/admin/inspections/{id}/verify', [EquipmentInspectionController::class, 'verifyReport'])->name('admin.inspections.verify');
    });

    // Route Super Admin 
    Route::middleware(['role:Super Admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::get('/dashboard', [SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/users', [SuperAdminController::class, 'usersIndex'])->name('users.index');

        Route::get('/users/export', [SuperAdminController::class, 'usersExport'])->name('users.export');
        
        Route::get('/users/create', [SuperAdminController::class, 'usersCreate'])->name('users.create');
        Route::post('/users', [SuperAdminController::class, 'usersStore'])->name('users.store');
        Route::get('/users/{id}/edit', [SuperAdminController::class, 'usersEdit'])->name('users.edit');
        Route::put('/users/{id}', [SuperAdminController::class, 'usersUpdate'])->name('users.update');
        Route::delete('/users/{id}', [SuperAdminController::class, 'usersDestroy'])->name('users.destroy');

        
        Route::get('/departments', [SuperAdminController::class, 'departmentsIndex'])->name('departments.index');
        Route::post('/departments', [SuperAdminController::class, 'departmentsStore'])->name('departments.store');
        Route::delete('/departments/{id}', [SuperAdminController::class, 'departmentsDestroy'])->name('departments.destroy');

        Route::get('/tickets', [SuperAdminController::class, 'ticketsIndex'])->name('tickets.index');
        Route::get('/tickets/create', [SuperAdminController::class, 'ticketsCreate'])->name('tickets.create');
        Route::post('/tickets', [SuperAdminController::class, 'ticketsStore'])->name('tickets.store');
        Route::get('/tickets/{id}/edit', [SuperAdminController::class, 'ticketsEdit'])->name('tickets.edit');
        Route::put('/tickets/{id}', [SuperAdminController::class, 'ticketsUpdate'])->name('tickets.update');
        Route::get('/tickets/export', [SuperAdminController::class, 'ticketsExport'])->name('tickets.export');

        Route::get('/messages', [SuperAdminController::class, 'messagesIndex'])->name('messages.index');
        Route::post('/messages/{ticket_id}/reply', [SuperAdminController::class, 'messagesReply'])->name('messages.reply');

        Route::get('/my-messages', [SuperAdminController::class, 'myMessages'])->name('my-messages.index');
        Route::post('/my-messages/{ticketId}', [SuperAdminController::class, 'replyMyMessage'])->name('my-messages.reply');

        Route::delete('/tickets/{id}', [SuperAdminController::class, 'ticketsDestroy'])->name('tickets.destroy');
        
        Route::get('/inventory', [SuperAdminController::class, 'inventoryIndex'])->name('inventory.index');
        Route::get('/inventory/create', [SuperAdminController::class, 'inventoryCreate'])->name('inventory.create');
        Route::post('/inventory', [SuperAdminController::class, 'inventoryStore'])->name('inventory.store');
        Route::get('/inventory/{id}/edit', [SuperAdminController::class, 'inventoryEdit'])->name('inventory.edit');
        Route::put('/inventory/{id}', [SuperAdminController::class, 'inventoryUpdate'])->name('inventory.update');
        Route::get('/inventory/export', [SuperAdminController::class, 'inventoryExport'])->name('inventory.export');
        Route::delete('/inventory/{id}', [SuperAdminController::class, 'inventoryDestroy'])->name('inventory.destroy');

        Route::get('/inspections/list', [EquipmentInspectionController::class, 'list'])->name('inspections.list');
        Route::get('/inspections/export/list', [EquipmentInspectionController::class, 'exportList'])->name('inspections.export.list');
        Route::get('/inspections/{id}', [EquipmentInspectionController::class, 'show'])->name('inspections.show');
        Route::get('/inspections/{id}/export', [EquipmentInspectionController::class, 'exportSingle'])->name('inspections.export.single');
        Route::post('/inspections/{id}/verify', [EquipmentInspectionController::class, 'verifyReport'])->name('inspections.verify');
        Route::delete('/inspections/{id}', [EquipmentInspectionController::class, 'destroy'])->name('inspections.destroy');
    });

});