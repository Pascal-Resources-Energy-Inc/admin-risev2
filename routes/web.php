<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/
use App\Http\Controllers\UserController;
use App\Http\Controllers\DealerController;

Route::get('/', 'HomeController@index')->name('home');
Route::get('/ad-dashboard', 'HomeController@adDashboard')->name('ad-dashboard');
Route::get('/guest-order', 'OrderController@guestOrder')->name('guest-order');
Route::post('/guest-order', 'OrderController@storeGuest')->name('guest-order.store');

Auth::routes();

Route::get('password/reset', 'Auth\ForgotPasswordController@showLinkRequestForm')->name('password.request');
Route::post('password/email', 'Auth\ForgotPasswordController@sendResetLinkEmail')->name('password.email');
Route::get('password/otp', 'Auth\ForgotPasswordController@showOtpForm')->name('password.otp');
Route::post('password/verify-otp', 'Auth\ForgotPasswordController@verifyOtp')->name('password.verify-otp');
Route::get('password/reset/form', 'Auth\ForgotPasswordController@showResetForm')->name('password.reset.form');
Route::post('password/update', 'Auth\ForgotPasswordController@reset')->name('password.update');


Route::group(['middleware' => 'auth'], function () {

Route::get('/home', 'HomeController@index')->name('home');
Route::get('/transactions','TransactionController@index')->name('transactions');
Route::get('/transactions/export', 'TransactionController@export')->name('transactions.export');
Route::get('/ad-transactions','TransactionController@adTransactions')->name('ad-transactions');
Route::delete('/transactions/{id}', 'TransactionController@destroy')->name('transactions.destroy');
Route::post('/transactions/bulk-delete', 'TransactionController@bulkDelete')->name('transactions.bulkDelete');

Route::get('/get-province-details', 'HomeController@getProvinceDetails')->name('province.details');

// Products
Route::get('/about', 'HomeController@about')->name('about');
Route::get('/items', 'ItemController@index')->name('items');
Route::post('/items', 'ItemController@store')->name('items.store');
Route::put('/items/{item}', 'ItemController@update')->name('items.update');
Route::delete('/items/{item}', 'ItemController@destroy')->name('items.destroy');
Route::get('/products', 'ProductController@index')->name('products');
Route::get('/products/create', 'ProductController@create')->name('products.create');
Route::post('/products', 'ProductController@store')->name('products.store');
Route::put('/products/{id}', 'ProductController@update');
Route::delete('/products/{product}', 'ProductController@destroy')->name('products.destroy');
Route::post('/products/bulk-update', 'ProductController@storeBulk')
    ->name('products.storeBulk');

// Inventory Transfer
Route::get('/inventory-transfers', 'InventoryTransferController@index')->name('inventory-transfers.index');
Route::post('/inventory-transfers', 'InventoryTransferController@store')->name('inventory-transfers.store');
Route::delete('/inventory-transfers/{id}', 'InventoryTransferController@destroy')->name('inventory-transfers.destroy');

Route::get('/storelocation', 'HomeController@storelocation')->name('storelocation');
Route::get('/api/locations-map', 'HomeController@getLocationsForMap')->name('locations.map');
Route::get('/api/location-details/{id}/{type}', 'HomeController@getLocationDetails')->name('location.details');
Route::get('/home/monthly-data', 'HomeController@getMonthlyDataAjax')->name('home.monthly-data');
Route::get('/home/chart-data', 'HomeController@getChartDataAjax')->name('home.chart-data');
Route::get('/home/live-overview', 'HomeController@liveOverview')->name('home.live-overview');
// Route::get('/ad/philippine-map', 'HomeController@philippineDealerMap');

Route::post('/store-transaction','TransactionController@store')->name('new-transaction');
Route::post('/store-transaction-admin','TransactionController@storeAdmin')->name('new-transaction');
Route::post('/store-transaction-ad','TransactionController@storeAd')->name('ad.new-transaction');
Route::get('user-profile', 'UserController@view')->name('user-profile');
Route::put('user-profile/password', 'UserController@updatePassword')->name('user-profile.password');
Route::get('get-user/{id}','CustomerController@getUser');

Route::get('/search', 'SearchController@search')->name('search');
Route::get('/search/suggestions', 'SearchController@searchSuggestions')->name('search.suggestions');
Route::post('/loyalty-card/scan', 'SearchController@scanLoyaltyCard')->name('loyalty-card.scan');
Route::get('/profile/{id}/{type}', 'SearchController@viewProfile')->name('profile.view');
Route::post('/notification/save', 'NotificationController@saveNotification')->name('notification.save');
Route::post('/notification/mark-read', 'NotificationController@markAsRead')->name('notification.markRead');
Route::post('/notifications/mark-all-read', 'NotificationController@markAllAsRead')->name('notifications.markAllAsRead');
Route::get('/notifications/unread-count', 'NotificationController@getUnreadCount')->name('notifications.unreadCount');

// Route::get('/users','EditUserController@index')->name('users');
Route::put('edit-users/{id}', 'EditUserController@update')->name('edit-users');
Route::post('/new-admin','EditUserController@store')->name('new-admin');
Route::post('admin-privillege/{id}', 'EditUserController@updatePrivilege')->name('admin.privilege.update');
// Route::get('/users-data', 'EditUserController@datatable')->name('users.data');

// Area Distributor
Route::get('/ads','AreaDistributorController@index')->name('ads');
Route::get('view-ad/{id}', 'AreaDistributorController@view')->name('ad.view');
Route::post('/new-ad','AreaDistributorController@store')->name('new-ad');
Route::put('edit-ads/{id}', 'AreaDistributorController@update')->name('edit-ads');
Route::post('/geocode-location', 'AreaDistributorController@geocodeLocation')->name('geocode.location');
Route::post('ad/{id}/areas/update', 'AreaDistributorController@updateAreas')->name('update.areas');


// Provincial Distributor
Route::get('/pds','ProvincialDistributorController@index')->name('pds');

// Dealers Area Distributor
Route::get('/dealer-ads','AreaDistributorController@myDealer')->name('dealer-ads');

// Orders
Route::get('/orders','OrderController@index')->name('orders');
Route::get('/orders/export','OrderController@export')->name('orders.export');
Route::get('/orders/purchase-order','OrderController@purchaseOrder')->name('orders.purchase-order');
Route::post('/orders','OrderController@store')->name('orders.store');
Route::put('/orders/{id}', 'OrderController@update')->name('orders.update');

// Area Distributor Purchase Orders
Route::get('/ad-purchase-orders', 'AdPurchaseOrderController@index')->name('ad-purchase-orders.index');
Route::get('/ad-purchase-orders/export', 'AdPurchaseOrderController@export')->name('ad-purchase-orders.export');
Route::get('/ad-purchase-orders/create', 'AdPurchaseOrderController@create')->name('ad-purchase-orders.create');
Route::post('/ad-purchase-orders', 'AdPurchaseOrderController@store')->name('ad-purchase-orders.store');
Route::post('/ad-purchase-orders/products/{item}/favorite', 'AdPurchaseOrderController@toggleFavoriteProduct')->name('ad-purchase-orders.products.favorite');
Route::get('/warehouse/ad-purchase-orders/region-v', 'AdPurchaseOrderController@regionVWarehouseIndex')->name('warehouse-ad-purchase-orders.region-v');
Route::get('/warehouse/ad-purchase-orders/region-v/export', 'AdPurchaseOrderController@exportRegionVWarehouse')->name('warehouse-ad-purchase-orders.region-v.export');
Route::get('/ad-purchase-orders/{id}', 'AdPurchaseOrderController@show')->name('ad-purchase-orders.show');
Route::patch('/ad-purchase-orders/{id}/status', 'AdPurchaseOrderController@updateStatus')->name('ad-purchase-orders.updateStatus');
Route::delete('/ad-purchase-orders/{id}', 'AdPurchaseOrderController@destroy')->name('ad-purchase-orders.destroy');

Route::get('/dealers','DealerController@index')->name('dealers');
Route::get('/dealers/centers-for-mfi', 'DealerController@centersForMfi')->name('dealers.centers-for-mfi');
Route::get('/dealers/data', 'DealerController@datatable')->name('dealers.data');
Route::get('/dealers/export', 'DirectoryExportController@dealers')->name('dealers.export');
Route::get('/mds', 'MegaDealerController@index')->name('mds');
Route::get('/mega-dealers/data', 'MegaDealerController@datatable')->name('mega-dealers.data');
Route::get('/mega-dealers/export', 'DirectoryExportController@megaDealers')->name('mega-dealers.export');
Route::post('/mega-dealers', 'MegaDealerController@store')->name('mega-dealers.store');
Route::post('/mega-dealers/check-duplicate', 'MegaDealerController@checkDuplicate')->name('mega-dealers.check-duplicate');
Route::post('/mega-dealers/{id}/avatar', 'MegaDealerController@changeAvatar')->where('id', '[0-9]+')->name('mega-dealers.avatar');
Route::post('/mega-dealers/{id}/valid-id', 'MegaDealerController@uploadValidId')->where('id', '[0-9]+')->name('mega-dealers.valid-id');
Route::post('/mega-dealers/{id}/contract', 'MegaDealerController@contractSign')->where('id', '[0-9]+')->name('mega-dealers.contract');
Route::post('/mega-dealers/{id}/contract-attachments', 'BusinessContractAttachmentController@storeMegaDealer')->where('id', '[0-9]+')->name('mega-dealers.contract-attachments.store');
Route::post('/mega-dealers/{id}/contract-attachments/{attachmentId}/replace', 'BusinessContractAttachmentController@replaceMegaDealer')->where(['id' => '[0-9]+', 'attachmentId' => '[0-9]+'])->name('mega-dealers.contract-attachments.replace');
Route::get('/mega-dealers/{id}/contract-attachments/{attachmentId}', 'BusinessContractAttachmentController@downloadMegaDealer')->where(['id' => '[0-9]+', 'attachmentId' => '[0-9]+'])->name('mega-dealers.contract-attachments.download');
Route::get('/mega-dealers/{id}/contract-attachments/{attachmentId}/view', 'BusinessContractAttachmentController@viewMegaDealer')->where(['id' => '[0-9]+', 'attachmentId' => '[0-9]+'])->name('mega-dealers.contract-attachments.view');
Route::get('/mega-dealers/{id}/signature', 'MegaDealerController@sign')->where('id', '[0-9]+')->name('mega-dealers.signature');
Route::get('/mega-dealers/{id}', 'MegaDealerController@show')->where('id', '[0-9]+')->name('mega-dealers.show');
Route::put('/mega-dealers/{id}', 'MegaDealerController@update')->where('id', '[0-9]+')->name('mega-dealers.update');
Route::delete('/mega-dealers/{id}', 'MegaDealerController@destroy')->where('id', '[0-9]+')->name('mega-dealers.destroy');
Route::post('/new-dealer','DealerController@newDealer');
Route::post('/check-dealer-duplicate', 'DealerController@checkDuplicate')->name('check.dealer.duplicate');
Route::get('view-dealer/{id}', 'DealerController@view')->name('dealer.view');
Route::post('/change-avatar-dealer/{id}', 'DealerController@changeAvatar')->name('changeAvatar.dealer');
Route::get('valid-id-dealer/{id}', 'DealerController@showValidId')->where('id', '[0-9]+')->name('dealer.valid-id.show');
Route::post('valid-id-dealer/{id}', 'DealerController@uploadValidId')->where('id', '[0-9]+')->name('dealer.valid-id.store');
Route::post('/submit-contract-dealer/{id}','DealerController@contractSign')->name('sign');
Route::post('/dealers/{id}/contract-attachments', 'BusinessContractAttachmentController@storeDealer')->where('id', '[0-9]+')->name('dealers.contract-attachments.store');
Route::post('/dealers/{id}/contract-attachments/{attachmentId}/replace', 'BusinessContractAttachmentController@replaceDealer')->where(['id' => '[0-9]+', 'attachmentId' => '[0-9]+'])->name('dealers.contract-attachments.replace');
Route::get('/dealers/{id}/contract-attachments/{attachmentId}', 'BusinessContractAttachmentController@downloadDealer')->where(['id' => '[0-9]+', 'attachmentId' => '[0-9]+'])->name('dealers.contract-attachments.download');
Route::get('/dealers/{id}/contract-attachments/{attachmentId}/view', 'BusinessContractAttachmentController@viewDealer')->where(['id' => '[0-9]+', 'attachmentId' => '[0-9]+'])->name('dealers.contract-attachments.view');
Route::get('/dashboard-dealer','DealerController@show')->name('Dealer');
Route::post('/dealer/update/{id}', 'DealerController@update')->name('dealer.update');
Route::get('/get-zipcode1', [DealerController::class, 'getZipCode1']);

Route::get('/customers','CustomerController@index')->name('customers');
Route::get('/customers/data', 'CustomerController@datatable')->name('customers.data');
Route::get('/customers/export', 'DirectoryExportController@customers')->name('customers.export');
Route::get('/customers/territories-for-location', 'CustomerController@territoriesForLocation')->name('customers.territories-for-location');
Route::get('/customer','CustomerController@view')->name('customer');
Route::get('/dashboard-customer','CustomerController@show')->name('customer');
Route::get('/new-customer','CustomerController@newCustomer')->name('newcustomer');
Route::get('view-client/{id}', 'CustomerController@view')->name('client.view');
Route::post('new-customer','CustomerController@saveCustomer')->name('saveCustomer');
Route::post('/customer/update/{id}', 'CustomerController@update')->name('customer.update');
Route::post('/change-avatar/{id}','CustomerController@changeAvatar')->name('changeAvatar');
Route::post('/valid-id/{id}','CustomerController@uploadValidId')->name('uploadValidId');
Route::post('/submit-contract/{id}','CustomerController@contractSign')->name('sign');
Route::post('/customers/{id}/contract-attachments', 'CustomerController@uploadContractAttachments')->name('customers.contract-attachments.store');
Route::post('/customers/{id}/contract-attachments/{attachmentId}/replace', 'CustomerController@replaceContractAttachment')->name('customers.contract-attachments.replace');
Route::get('/customers/{id}/contract-attachments/{attachmentId}', 'CustomerController@downloadContractAttachment')->name('customers.contract-attachments.download');
Route::get('/customers/{id}/contract-attachments/{attachmentId}/view', 'CustomerController@viewContractAttachment')->name('customers.contract-attachments.view');

Route::get('/signature/{id}','CustomerController@sign');
Route::get('/signature-dealer/{id}','DealerController@sign');

Route::get('/rewards', 'RewardController@index')->name('rewards');
Route::post('/rewards', 'RewardController@store')->name('rewards.store');
Route::put('/rewards/{reward}', 'RewardController@update')->name('rewards.update');
Route::delete('/rewards/{reward}', 'RewardController@destroy')->name('rewards.destroy');

Route::post('/rewards/{id}/update-status', 'RewardController@updateStatus')->name('rewards.updateStatus');

Route::get('/vouchers', 'VoucherController@index')->name('vouchers');
Route::get('/my-vouchers', 'VoucherController@myVouchers')->name('vouchers.mine');
Route::get('/vouchers/export', 'VoucherController@export')->name('vouchers.export');
Route::get('/vouchers/distributor-areas', 'VoucherController@distributorAreas')->name('vouchers.distributor-areas');
Route::get('/vouchers/{voucher}/ad-orders', 'VoucherController@adOrders')->name('vouchers.ad-orders');
Route::get('/vouchers/{voucher}/ad-orders/export', 'VoucherController@exportAdOrders')->name('vouchers.ad-orders.export');
Route::get('/vouchers/import-template', 'VoucherController@exportImportTemplate')->name('vouchers.import-template');
Route::post('/vouchers', 'VoucherController@store')->name('vouchers.store');
Route::post('/vouchers/upload', 'VoucherController@upload')->name('vouchers.upload');
Route::put('/vouchers/{voucher}', 'VoucherController@update')->name('vouchers.update');
Route::delete('/vouchers/{voucher}', 'VoucherController@destroy')->name('vouchers.destroy');
Route::get('/vouchers/available-for-territory', 'VoucherController@availableForTerritory')->name('vouchers.available-for-territory');
Route::post('/vouchers/check', 'VoucherController@check')->name('vouchers.check');

// Raffles
Route::get('/raffles', 'RaffleController@index')->name('raffles');
Route::post('/raffles', 'RaffleController@store')->name('raffles.store');
Route::put('/raffles/{raffle}', 'RaffleController@update')->name('raffles.update');
Route::delete('/raffles/{raffle}', 'RaffleController@destroy')->name('raffles.destroy');
Route::post('/raffles/{raffle}/entries', 'RaffleController@storeEntry')->name('raffles.entries.store');
Route::delete('/raffles/{raffle}/entries/{entry}', 'RaffleController@destroyEntry')->name('raffles.entries.destroy');
Route::post('/raffles/{raffle}/draw', 'RaffleController@draw')->name('raffles.draw');

// Users
Route::get('/users/{id}/show', 'UserController@show');

Route::post('/users/update', 'UserController@update')->name('users.update');
Route::post('/users/access-update', 'UserController@updateAccess')->name('users.access.update');

Route::get('/users/data', 'UserController@datatable')->name('users.data');

Route::get('/users','UserController@index')->name('users');
Route::post('/new-user','UserController@store')->name('new-admin');
Route::post('/generate-partner-code', 'UserController@generatePartnerCode')->name('generate.partner.code');
Route::post('/check-mothers-name', 'UserController@checkMothersName')->name('check.mothers.name');
Route::post('/check-user-duplicate', 'UserController@checkDuplicate')->name('check.user.duplicate');
Route::post('/get-zipcode', [UserController::class, 'getZipCode'])->name('get.zipcode');

// Reports
Route::get('/reports/daily-sales', 'ReportController@dailySalesReport')->name('dsr');
Route::get('/reports/daily-sales/export', 'ReportController@exportDailySales')->name('reports.daily.export');
Route::get('/reports/aging', 'ReportController@agingReport')->name('aging');
Route::get('/reports/dpo-report', 'ReportController@dpoReport')->name('dpo');
Route::get('/reports/isl-report', 'ReportController@inventoryStockLevelReport')->name('isl');
Route::get('/reports/isl-report/export', 'ReportController@exportInventoryStockLevel')->name('isl.export');
Route::get('/reports/monthly-sales', 'ReportController@monthlySalesReport')->name('monthly-sales');
Route::get('/reports/monthly-sales/export', 'ReportController@exportMonthlySales')->name('monthly-sales.export');
Route::get('/reports/voucher-history', 'ReportController@voucherHistoryReport')->name('voucher-history');
Route::get('/reports/voucher-history/export', 'ReportController@exportVoucherHistory')->name('voucher-history.export');

Route::get('/stock-requests', 'DealerStockRequestController@adminIndex')->name('admin.stock.requests');
Route::get('/stock-requests/data', 'DealerStockRequestController@datatable')->name('admin.stock.requests.data');
Route::get('/stock-requests/{id}/attachments/{index}', 'DealerStockRequestController@viewAttachment')->name('admin.stock.requests.attachments.view');
Route::post('/stock-requests/{id}/approve', 'DealerStockRequestController@approve')->name('admin.stock.requests.approve');
Route::post('/stock-requests/{id}/reject', 'DealerStockRequestController@reject')->name('admin.stock.requests.reject');

Route::get('/center-chiefs', 'CenterChiefController@index')->name('center-chiefs.index');
Route::get('/center-chiefs/export', 'DirectoryExportController@centerChiefs')->name('center-chiefs.export');
Route::post('/center-chiefs', 'CenterChiefController@store')->name('center-chiefs.store');
Route::put('/center-chiefs/{centerChief}', 'CenterChiefController@update')->name('center-chiefs.update');
Route::delete('/center-chiefs/{centerChief}', 'CenterChiefController@destroy')->name('center-chiefs.destroy');

Route::get('/centers', 'CenterController@index')->name('centers.index');
Route::get('/centers/data', 'CenterController@datatable')->name('centers.data');
Route::post('/centers', 'CenterController@store')->name('centers.store');
Route::put('/centers/{center}', 'CenterController@update')->name('centers.update');
Route::delete('/centers/{center}', 'CenterController@destroy')->name('centers.destroy');

// Serial Number Management
Route::get('/serial-numbers', 'SerialNumberController@index')->name('serial-numbers.index');
Route::post('/serial-numbers', 'SerialNumberController@store')->name('serial-numbers.store');
Route::put('/serial-numbers/{id}', 'SerialNumberController@update')->name('serial-numbers.update');

});

