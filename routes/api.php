<?php

use App\Http\Controllers\V1\Auth\AuthController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\V1\Role\RoleController;
use App\Http\Controllers\V1\User\UserController;
use App\Http\Controllers\V1\Permission\PermissionController;
use App\Http\Controllers\V1\ActivityLog\ActivityLogController;
use App\Http\Controllers\V1\Tenant\TenantController;
use App\Http\Controllers\V1\TenantSetting\TenantSettingController;
use App\Http\Controllers\V1\TenantIntegration\TenantIntegrationController;
use App\Http\Controllers\V1\Dashboard\DashboardController;
use App\Http\Controllers\V1\Customer\CustomerController;
use App\Http\Controllers\V1\ProductCategory\ProductCategoryController;
use App\Http\Controllers\V1\Product\ProductController;
use App\Http\Controllers\V1\ProductVariant\ProductVariantController;
use App\Http\Controllers\V1\StockMovement\StockMovementController;
use App\Http\Controllers\V1\Order\OrderController;
use App\Http\Controllers\V1\Order\OrderLabelController;
use App\Http\Controllers\V1\City\CityController;
use App\Http\Controllers\V1\OrderAttachment\OrderAttachmentController;
use App\Http\Controllers\V1\OrderPayment\OrderPaymentController;
use App\Http\Controllers\V1\Invoice\InvoiceController;
use App\Http\Controllers\V1\Quotation\QuotationController;
use App\Http\Controllers\V1\Supplier\SupplierController;
use App\Http\Controllers\V1\Purchase\PurchaseController;
use App\Http\Controllers\V1\PurchasePayment\PurchasePaymentController;
use App\Http\Controllers\V1\RawMaterial\RawMaterialController;
use App\Http\Controllers\V1\RawMaterialCategory\RawMaterialCategoryController;
use App\Http\Controllers\V1\RawMaterialMovement\RawMaterialMovementController;
use App\Http\Controllers\V1\PurchaseAttachment\PurchaseAttachmentController;
use App\Http\Controllers\V1\Recipe\RecipeController;
use App\Http\Controllers\V1\ProductionOrder\ProductionOrderController;
use App\Http\Controllers\V1\CostType\CostTypeController;
use App\Http\Controllers\V1\Customization\CustomizationController;
use App\Http\Controllers\V1\SupplierBill\SupplierBillController;
use App\Http\Controllers\V1\SupplierBillPayment\SupplierBillPaymentController;
use App\Http\Controllers\V1\ExpenseCategory\ExpenseCategoryController;
use App\Http\Controllers\V1\Expense\ExpenseController;
use App\Http\Controllers\V1\Report\ReportController;
use App\Http\Controllers\V1\ProductBatch\ProductBatchController;
use App\Http\Controllers\V1\WhatsappConversation\WhatsappConversationController;
use App\Http\Controllers\V1\WhatsappSetting\WhatsappSettingController;
use App\Http\Controllers\V1\WhatsappWebhook\WhatsappWebhookController;

Route::prefix('v1')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::post('login', [AuthController::class, 'login']);
        Route::post('logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
        Route::put('update-profile', [AuthController::class, 'updateProfile'])
            ->middleware('auth:sanctum');
        Route::put('change-password', [AuthController::class, 'changePassword'])
            ->middleware('auth:sanctum');
        Route::put('switch-tenant', [AuthController::class, 'switchTenant'])
            ->middleware('auth:sanctum');
        Route::post('forgot-password', [AuthController::class, 'forgotPassword']);
        Route::post('reset-password', [AuthController::class, 'resetPassword']);
    });

    Route::prefix('roles')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [RoleController::class, 'index']);
        Route::get('{roleId}', [RoleController::class, 'show']);
        Route::post('/', [RoleController::class, 'store']);
        Route::put('{roleId}', [RoleController::class, 'update']);
        Route::delete('{roleId}', [RoleController::class, 'destroy']);
    });

    Route::prefix('permissions')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [PermissionController::class, 'index']);
        Route::get('{permissionId}', [PermissionController::class, 'show']);
        Route::post('/', [PermissionController::class, 'store']);
        Route::put('{permissionId}', [PermissionController::class, 'update']);
        Route::delete('{permissionId}', [PermissionController::class, 'destroy']);
    });

    Route::prefix('users')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [UserController::class, 'index']);
        Route::get('{userId}', [UserController::class, 'show']);
        Route::post('/', [UserController::class, 'store']);
        Route::put('{userId}', [UserController::class, 'update']);
        Route::delete('{userId}', [UserController::class, 'destroy']);
        Route::put('{userId}/reset-password', [UserController::class, 'resetPassword']);
    });

    Route::prefix('activity-logs')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ActivityLogController::class, 'index']);
        Route::get('{activityLogId}', [ActivityLogController::class, 'show']);
    });

    Route::prefix('tenants')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [TenantController::class, 'index']);
        Route::get('{tenantId}', [TenantController::class, 'show']);
        Route::post('/', [TenantController::class, 'store']);
        Route::put('{tenantId}', [TenantController::class, 'update']);
        Route::delete('{tenantId}', [TenantController::class, 'destroy']);
    });

    Route::prefix('tenant-settings')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [TenantSettingController::class, 'show']);
        Route::put('/', [TenantSettingController::class, 'update']);
    });

    Route::prefix('tenant-integrations')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [TenantIntegrationController::class, 'index']);
        Route::get('{tenantIntegrationId}', [TenantIntegrationController::class, 'show']);
        Route::post('/', [TenantIntegrationController::class, 'store']);
        Route::put('{tenantIntegrationId}', [TenantIntegrationController::class, 'update']);
        Route::delete('{tenantIntegrationId}', [TenantIntegrationController::class, 'destroy']);
    });

    Route::prefix('customers')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [CustomerController::class, 'index']);
        Route::get('{customerId}', [CustomerController::class, 'show']);
        Route::post('/', [CustomerController::class, 'store']);
        Route::put('{customerId}', [CustomerController::class, 'update']);
        Route::delete('{customerId}', [CustomerController::class, 'destroy']);
    });

    Route::prefix('product-categories')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ProductCategoryController::class, 'index']);
        Route::get('{productCategoryId}', [ProductCategoryController::class, 'show']);
        Route::post('/', [ProductCategoryController::class, 'store']);
        Route::put('{productCategoryId}', [ProductCategoryController::class, 'update']);
        Route::delete('{productCategoryId}', [ProductCategoryController::class, 'destroy']);
    });

    Route::prefix('products')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ProductController::class, 'index']);
        Route::get('{productId}', [ProductController::class, 'show']);
        Route::post('/', [ProductController::class, 'store']);
        Route::put('{productId}', [ProductController::class, 'update']);
        Route::delete('{productId}', [ProductController::class, 'destroy']);
    });

    Route::prefix('product-variants')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ProductVariantController::class, 'index']);
        Route::get('{productVariantId}', [ProductVariantController::class, 'show']);
    });

    Route::prefix('stock-movements')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [StockMovementController::class, 'index']);
        Route::post('/', [StockMovementController::class, 'store']);
    });

    Route::prefix('cities')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [CityController::class, 'index']);
    });

    Route::prefix('orders')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [OrderController::class, 'index']);
        Route::get('delivery-options', [OrderController::class, 'deliveryOptions']);
        Route::get('labels', [OrderLabelController::class, 'pdf']);
        Route::get('{orderId}', [OrderController::class, 'show']);
        Route::post('/', [OrderController::class, 'store']);
        Route::delete('{orderId}', [OrderController::class, 'destroy']);
        Route::put('{orderId}', [OrderController::class, 'update']);
        Route::put('{orderId}/status', [OrderController::class, 'updateStatus']);
        Route::post('{orderId}/book-courier', [OrderController::class, 'bookCourier']);
        Route::post('{orderId}/payments', [OrderPaymentController::class, 'store']);
        Route::delete('{orderId}/payments/{orderPaymentId}', [OrderPaymentController::class, 'destroy']);
        Route::post('{orderId}/invoice', [InvoiceController::class, 'store']);
        Route::post('{orderId}/attachments', [OrderAttachmentController::class, 'store']);
        Route::get('{orderId}/attachments/{orderAttachmentId}', [OrderAttachmentController::class, 'show']);
        Route::delete('{orderId}/attachments/{orderAttachmentId}', [OrderAttachmentController::class, 'destroy']);
    });

    Route::prefix('invoices')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [InvoiceController::class, 'index']);
        Route::get('{invoiceId}/pdf', [InvoiceController::class, 'pdf']);
    });

    Route::prefix('quotations')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [QuotationController::class, 'index']);
        Route::get('{quotationId}', [QuotationController::class, 'show']);
        Route::get('{quotationId}/pdf', [QuotationController::class, 'pdf']);
        Route::post('/', [QuotationController::class, 'store']);
        Route::put('{quotationId}', [QuotationController::class, 'update']);
        Route::put('{quotationId}/status', [QuotationController::class, 'updateStatus']);
        Route::delete('{quotationId}', [QuotationController::class, 'destroy']);
    });

    Route::prefix('suppliers')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [SupplierController::class, 'index']);
        Route::get('{supplierId}', [SupplierController::class, 'show']);
        Route::post('/', [SupplierController::class, 'store']);
        Route::put('{supplierId}', [SupplierController::class, 'update']);
        Route::delete('{supplierId}', [SupplierController::class, 'destroy']);
    });

    Route::prefix('purchases')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [PurchaseController::class, 'index']);
        Route::get('{purchaseId}', [PurchaseController::class, 'show']);
        Route::post('/', [PurchaseController::class, 'store']);
        Route::put('{purchaseId}', [PurchaseController::class, 'update']);
        Route::put('{purchaseId}/status', [PurchaseController::class, 'updateStatus']);
        Route::delete('{purchaseId}', [PurchaseController::class, 'destroy']);
        Route::post('{purchaseId}/payments', [PurchasePaymentController::class, 'store']);
        Route::delete('{purchaseId}/payments/{purchasePaymentId}', [PurchasePaymentController::class, 'destroy']);
        Route::post('{purchaseId}/attachments', [PurchaseAttachmentController::class, 'store']);
        Route::get('{purchaseId}/attachments/{purchaseAttachmentId}', [PurchaseAttachmentController::class, 'show']);
        Route::delete(
            '{purchaseId}/attachments/{purchaseAttachmentId}',
            [PurchaseAttachmentController::class, 'destroy']
        );
    });

    Route::prefix('raw-material-categories')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [RawMaterialCategoryController::class, 'index']);
        Route::get('{rawMaterialCategoryId}', [RawMaterialCategoryController::class, 'show']);
        Route::post('/', [RawMaterialCategoryController::class, 'store']);
        Route::put('{rawMaterialCategoryId}', [RawMaterialCategoryController::class, 'update']);
        Route::delete('{rawMaterialCategoryId}', [RawMaterialCategoryController::class, 'destroy']);
    });

    Route::prefix('raw-materials')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [RawMaterialController::class, 'index']);
        Route::get('{rawMaterialId}', [RawMaterialController::class, 'show']);
        Route::post('/', [RawMaterialController::class, 'store']);
        Route::put('{rawMaterialId}', [RawMaterialController::class, 'update']);
        Route::delete('{rawMaterialId}', [RawMaterialController::class, 'destroy']);
    });

    Route::prefix('raw-material-movements')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [RawMaterialMovementController::class, 'index']);
        Route::post('/', [RawMaterialMovementController::class, 'store']);
    });

    Route::prefix('recipes')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [RecipeController::class, 'index']);
        Route::get('{recipeId}', [RecipeController::class, 'show']);
        Route::post('/', [RecipeController::class, 'store']);
        Route::put('{recipeId}', [RecipeController::class, 'update']);
        Route::delete('{recipeId}', [RecipeController::class, 'destroy']);
    });

    Route::prefix('production-orders')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ProductionOrderController::class, 'index']);
        Route::get('{productionOrderId}', [ProductionOrderController::class, 'show']);
        Route::post('/', [ProductionOrderController::class, 'store']);
        Route::put('{productionOrderId}', [ProductionOrderController::class, 'update']);
        Route::put('{productionOrderId}/status', [ProductionOrderController::class, 'updateStatus']);
        Route::delete('{productionOrderId}', [ProductionOrderController::class, 'destroy']);
        Route::post('{productionOrderId}/receipts', [ProductionOrderController::class, 'receive']);
        Route::delete(
            '{productionOrderId}/receipts/{productionReceiptId}',
            [ProductionOrderController::class, 'destroyReceipt']
        );
        Route::post('{productionOrderId}/material-returns', [ProductionOrderController::class, 'returnMaterials']);
        Route::post(
            '{productionOrderId}/steps/{productionOrderCostId}/done',
            [ProductionOrderController::class, 'markStepDone']
        );
        Route::delete(
            '{productionOrderId}/steps/{productionOrderCostId}/done',
            [ProductionOrderController::class, 'undoStepDone']
        );
    });

    Route::prefix('cost-types')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [CostTypeController::class, 'index']);
        Route::get('{costTypeId}', [CostTypeController::class, 'show']);
        Route::post('/', [CostTypeController::class, 'store']);
        Route::put('{costTypeId}', [CostTypeController::class, 'update']);
        Route::delete('{costTypeId}', [CostTypeController::class, 'destroy']);
    });

    Route::prefix('customizations')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [CustomizationController::class, 'index']);
        Route::get('{customizationId}', [CustomizationController::class, 'show']);
        Route::post('/', [CustomizationController::class, 'store']);
        Route::put('{customizationId}', [CustomizationController::class, 'update']);
        Route::delete('{customizationId}', [CustomizationController::class, 'destroy']);
    });

    Route::prefix('supplier-bills')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [SupplierBillController::class, 'index']);
        Route::get('unbilled', [SupplierBillController::class, 'unbilled']);
        Route::get('{supplierBillId}', [SupplierBillController::class, 'show']);
        Route::get('{supplierBillId}/pdf', [SupplierBillController::class, 'pdf']);
        Route::post('/', [SupplierBillController::class, 'store']);
        Route::put('{supplierBillId}', [SupplierBillController::class, 'update']);
        Route::put('{supplierBillId}/cancel', [SupplierBillController::class, 'cancel']);
        Route::delete('{supplierBillId}', [SupplierBillController::class, 'destroy']);
        Route::post('{supplierBillId}/payments', [SupplierBillPaymentController::class, 'store']);
        Route::delete(
            '{supplierBillId}/payments/{supplierBillPaymentId}',
            [SupplierBillPaymentController::class, 'destroy']
        );
    });

    Route::prefix('expense-categories')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ExpenseCategoryController::class, 'index']);
        Route::get('{expenseCategoryId}', [ExpenseCategoryController::class, 'show']);
        Route::post('/', [ExpenseCategoryController::class, 'store']);
        Route::put('{expenseCategoryId}', [ExpenseCategoryController::class, 'update']);
        Route::delete('{expenseCategoryId}', [ExpenseCategoryController::class, 'destroy']);
    });

    Route::prefix('expenses')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ExpenseController::class, 'index']);
        Route::get('summary', [ExpenseController::class, 'summary']);
        Route::get('{expenseId}', [ExpenseController::class, 'show']);
        Route::post('/', [ExpenseController::class, 'store']);
        Route::put('{expenseId}', [ExpenseController::class, 'update']);
        Route::delete('{expenseId}', [ExpenseController::class, 'destroy']);
    });

    Route::get('dashboard', [DashboardController::class, 'index'])->middleware('auth:sanctum');

    Route::prefix('reports')->middleware('auth:sanctum')->group(function () {
        Route::get('profit', [ReportController::class, 'profit']);
        Route::get('product-profit', [ReportController::class, 'productProfit']);
        Route::get('money-out', [ReportController::class, 'moneyOut']);
        Route::get('stock-value', [ReportController::class, 'stockValue']);
        Route::get('orders/{orderId}/profit', [ReportController::class, 'orderProfit']);
    });

    Route::prefix('product-batches')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [ProductBatchController::class, 'index']);
        Route::post('merge', [ProductBatchController::class, 'merge']);
        Route::get('{productBatchId}', [ProductBatchController::class, 'show']);
    });

    Route::prefix('whatsapp-conversations')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [WhatsappConversationController::class, 'index']);
        Route::get('summary', [WhatsappConversationController::class, 'summary']);
        Route::get('{whatsappConversationId}', [WhatsappConversationController::class, 'show']);
        Route::put('{whatsappConversationId}/status', [WhatsappConversationController::class, 'updateStatus']);
        Route::post('{whatsappConversationId}/messages', [WhatsappConversationController::class, 'reply']);
        Route::get('{whatsappConversationId}/messages/{whatsappMessageId}/media', [
            WhatsappConversationController::class, 'media',
        ]);
    });

    Route::prefix('whatsapp-settings')->middleware('auth:sanctum')->group(function () {
        Route::get('/', [WhatsappSettingController::class, 'show']);
        Route::put('/', [WhatsappSettingController::class, 'update']);
    });

    Route::prefix('whatsapp')->group(function () {
        Route::get('webhook', [WhatsappWebhookController::class, 'verify']);
        Route::post('webhook', [WhatsappWebhookController::class, 'handle']);
    });
});
