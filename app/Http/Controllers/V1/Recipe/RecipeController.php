<?php

namespace App\Http\Controllers\V1\Recipe;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Recipe\StoreRecipeRequest;
use App\Http\Requests\Recipe\UpdateRecipeRequest;
use App\Services\Recipe\RecipeService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class RecipeController extends Controller implements HasMiddleware
{
    protected RecipeService $recipeService;

    /**
     * @param RecipeService $recipeService
     */
    public function __construct(RecipeService $recipeService)
    {
        $this->recipeService = $recipeService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view recipe', only: ['index', 'show']),
            new Middleware('permission:create recipe', only: ['store']),
            new Middleware('permission:edit recipe', only: ['update']),
            new Middleware('permission:delete recipe', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all recipes with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'is_active', 'product_variant_id', 'raw_material_id']);
            $perPage = $request->input('per_page') ?? null;

            $recipes = $this->recipeService->index($search, $perPage);

            return $this->successResponse(
                data: $recipes,
                message: 'Recipes retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching recipes-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific recipe by ID
     *
     * @param int $recipeId
     * @return JsonResponse
     */
    public function show(int $recipeId): JsonResponse
    {
        try {
            $recipe = $this->recipeService->show($recipeId);

            return $this->successResponse(
                data: $recipe,
                message: 'Recipe retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a recipe-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new recipe
     *
     * @param StoreRecipeRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreRecipeRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for recipe', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $recipe = $this->recipeService->store($request->validated());

            return $this->successResponse(
                data: $recipe,
                message: 'Recipe created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a recipe-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the recipe
     *
     * @param UpdateRecipeRequest $request
     * @param int $recipeId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateRecipeRequest $request, int $recipeId): JsonResponse
    {
        try {
            Log::info('Update request received for recipe: ' . $recipeId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $recipe = $this->recipeService->update($recipeId, $request->validated());

            return $this->successResponse(
                data: $recipe,
                message: 'Recipe updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the recipe-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the recipe
     *
     * @param int $recipeId
     * @return JsonResponse
     */
    public function destroy(int $recipeId): JsonResponse
    {
        try {
            Log::info('Recipe delete request received: ' . $recipeId);

            $this->recipeService->destroy($recipeId);

            return $this->successResponse(
                message: 'Recipe deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the recipe-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
