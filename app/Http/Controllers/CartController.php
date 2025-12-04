<?php

namespace App\Http\Controllers;

use App\Services\CartService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use OpenApi\Annotations as OA;

/**
 * @OA\Info(
 *     title="Lunar Cart API",
 *     version="1.0.0",
 *     description="Cart drawer endpoints powered by Lunar Core"
 * )
 * @OA\Server(
 *     url=L5_SWAGGER_CONST_HOST,
 *     description="Application host"
 * )
 * @OA\Schema(
 *     schema="CartItem",
 *     @OA\Property(property="id", type="integer", example=1),
 *     @OA\Property(property="product_title", type="string", example="Product name"),
 *     @OA\Property(property="variant_sku", type="string", example="SKU-001"),
 *     @OA\Property(property="quantity", type="integer", example=2),
 *     @OA\Property(property="unit_price", type="string", example="10.00"),
 *     @OA\Property(property="line_total", type="string", example="20.00")
 * )
 * @OA\Schema(
 *     schema="CartTotals",
 *     @OA\Property(property="subtotal", type="string", example="20.00"),
 *     @OA\Property(property="tax", type="string", example="0.00"),
 *     @OA\Property(property="total", type="string", example="20.00")
 * )
 * @OA\Schema(
 *     schema="CartSummary",
 *     @OA\Property(property="items", type="array", @OA\Items(ref="#/components/schemas/CartItem")),
 *     @OA\Property(property="totals", ref="#/components/schemas/CartTotals"),
 *     @OA\Property(property="count", type="integer", example=2)
 * )
 * @OA\Tag(
 *     name="Cart",
 *     description="Operations for the shopping cart drawer"
 * )
 */
class CartController extends Controller
{
    public function __construct(protected CartService $cartService)
    {
    }

    /**
     * @OA\Post(
     *   path="/api/cart/lines",
     *   tags={"Cart"},
     *   summary="Add a product variant to the cart",
     *   operationId="cartAddLine",
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"variant_id"},
     *       @OA\Property(property="variant_id", type="integer", example=1),
     *       @OA\Property(property="quantity", type="integer", example=1, nullable=true)
     *     )
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Updated cart summary",
     *     @OA\JsonContent(ref="#/components/schemas/CartSummary")
     *   ),
     *   @OA\Response(response=422, description="Validation error")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $table = config('lunar.database.table_prefix').'product_variants';
        $data = $request->validate([
            'variant_id' => ['required', 'integer', "exists:{$table},id"],
            'quantity' => ['sometimes', 'integer', 'min:1'],
        ]);

        $summary = $this->cartService->addLine(
            $data['variant_id'],
            $data['quantity'] ?? 1
        );

        return response()->json($summary);
    }

    /**
     * @OA\Patch(
     *   path="/api/cart/lines/{line}",
     *   tags={"Cart"},
     *   summary="Update the quantity for a cart line",
     *   operationId="cartUpdateLine",
     *   @OA\Parameter(
     *     name="line",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\RequestBody(
     *     required=true,
     *     @OA\JsonContent(
     *       required={"quantity"},
     *       @OA\Property(property="quantity", type="integer", example=2)
     *     )
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Updated cart summary",
     *     @OA\JsonContent(ref="#/components/schemas/CartSummary")
     *   ),
     *   @OA\Response(response=404, description="Cart line not found"),
     *   @OA\Response(response=422, description="Validation error")
     * )
     */
    public function update(Request $request, int $line): JsonResponse
    {
        $data = $request->validate([
            'quantity' => ['required', 'integer', 'min:0'],
        ]);

        $summary = $this->cartService->updateLine($line, $data['quantity']);

        return response()->json($summary);
    }

    /**
     * @OA\Delete(
     *   path="/api/cart/lines/{line}",
     *   tags={"Cart"},
     *   summary="Remove a cart line",
     *   operationId="cartDeleteLine",
     *   @OA\Parameter(
     *     name="line",
     *     in="path",
     *     required=true,
     *     @OA\Schema(type="integer")
     *   ),
     *   @OA\Response(
     *     response=200,
     *     description="Updated cart summary",
     *     @OA\JsonContent(ref="#/components/schemas/CartSummary")
     *   ),
     *   @OA\Response(response=404, description="Cart line not found")
     * )
     */
    public function destroyLine(int $line): JsonResponse
    {
        $summary = $this->cartService->removeLine($line);

        return response()->json($summary);
    }

    /**
     * @OA\Delete(
     *   path="/api/cart",
     *   tags={"Cart"},
     *   summary="Clear the cart and remove all lines",
     *   operationId="cartClear",
     *   @OA\Response(
     *     response=200,
     *     description="Empty cart summary",
     *     @OA\JsonContent(ref="#/components/schemas/CartSummary")
     *   )
     * )
     */
    public function clear(): JsonResponse
    {
        $summary = $this->cartService->clear();

        return response()->json($summary);
    }

    /**
     * @OA\Get(
     *   path="/api/cart/summary",
     *   tags={"Cart"},
     *   summary="Get the cart summary for the drawer",
     *   operationId="cartSummary",
     *   @OA\Response(
     *     response=200,
     *     description="Cart summary payload",
     *     @OA\JsonContent(ref="#/components/schemas/CartSummary")
     *   )
     * )
     */
    public function summary(): JsonResponse
    {
        return response()->json(
            $this->cartService->summary()
        );
    }
}
