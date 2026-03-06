<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BoardStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class BoardController extends Controller
{
    public function __construct(
        private BoardStorage $board
    ) {}

    public function index(): JsonResponse
    {
        return response()->json(['tiles' => $this->board->all()]);
    }

    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jira_ticket_id' => 'required|string|max:64',
            'type' => 'required|string|in:bug,tech_debt,ux_ui,feature_request,idp,bonus',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $tile = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'jira_ticket_id' => $request->input('jira_ticket_id'),
            'type' => $request->input('type'),
            'parent_tile_id' => $request->input('parent_tile_id'), // for bonus tiles from wheel
        ];
        $id = $this->board->add($tile);
        $tile['id'] = $id;
        $tile['created_at'] = now()->toIso8601String();
        return response()->json(['tile' => $tile], 201);
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        if (!$request->user()?->isAdmin()) {
            return response()->json(['message' => 'Forbidden'], 403);
        }
        if (!$this->board->remove($id)) {
            return response()->json(['message' => 'Tile not found'], 404);
        }
        return response()->json(['ok' => true]);
    }

    public function spin(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'jira_ticket_id' => 'required|string|max:64',
            'type' => 'required|string|in:bug,tech_debt,ux_ui,feature_request,idp',
        ]);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $mainTile = [
            'user_id' => $user->id,
            'user_name' => $user->name,
            'user_email' => $user->email,
            'jira_ticket_id' => $request->input('jira_ticket_id'),
            'type' => $request->input('type'),
            'parent_tile_id' => null,
        ];
        $mainId = $this->board->add($mainTile);

        $outcome = $this->wheelOutcome();
        $bonusTiles = [];
        if ($outcome === 'donuts') {
            $mainTileWithMeta = array_merge($mainTile, [
                'id' => $mainId,
                'created_at' => now()->toIso8601String(),
                'donuts_win' => true,
            ]);
            return response()->json([
                'main_tile_id' => $mainId,
                'outcome' => 'donuts',
                'bonus_count' => 0,
                'tiles' => [$mainTileWithMeta],
            ]);
        }

        $bonusCount = (int) $outcome;
        for ($i = 0; $i < $bonusCount; $i++) {
            $bonusTiles[] = [
                'user_id' => $user->id,
                'user_name' => $user->name,
                'user_email' => $user->email,
                'jira_ticket_id' => $request->input('jira_ticket_id'),
                'type' => 'bonus',
                'parent_tile_id' => $mainId,
            ];
        }
        $this->board->addMany($bonusTiles);
        $allTiles = $this->board->all();
        $newOnes = array_filter($allTiles, fn ($t) => $t['id'] === $mainId || ($t['parent_tile_id'] ?? '') === $mainId);

        return response()->json([
            'main_tile_id' => $mainId,
            'outcome' => $outcome,
            'bonus_count' => $bonusCount,
            'tiles' => array_values($newOnes),
        ]);
    }

    /** Wheel: 4× +1, 3× +2, 2× +3, 2× donuts (11 segments). */
    private function wheelOutcome(): string
    {
        $options = ['+1', '+1', '+1', '+1', '+2', '+2', '+2', '+3', '+3', 'donuts', 'donuts'];
        return $options[array_rand($options)];
    }
}
