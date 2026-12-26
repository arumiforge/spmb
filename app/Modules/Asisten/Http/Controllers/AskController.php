<?php

declare(strict_types=1);

namespace App\Modules\Asisten\Http\Controllers;

use App\Modules\Asisten\Answers\Assistant;
use App\Modules\Asisten\Support\QuickChoices;
use App\Modules\Asisten\Support\Visitor;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** The two endpoints of the widget (D-281). They start no session and set no cookie; see Routes/widget.php. */
final readonly class AskController
{
    public function __construct(private Assistant $assistant, private QuickChoices $choices) {}

    public function ask(Request $request): JsonResponse
    {
        /** @var array{question: string, conversation?: string|null, ai?: bool} $data */
        $data = $request->validate([
            'question' => ['required', 'string', 'min:2', 'max:'.config()->integer('asisten.max_length')],
            'conversation' => ['nullable', 'uuid'],
            'ai' => ['sometimes', 'boolean'],
        ]);

        return new JsonResponse($this->assistant->ask(
            $data['question'],
            Visitor::key($request, $this->assistant->today()),
            $data['conversation'] ?? null,
            $request->boolean('ai'),
        ));
    }

    public function choose(Request $request): JsonResponse
    {
        /** @var array{id: string} $data */
        $data = $request->validate(['id' => ['required', 'string', 'max:40']]);
        $choice = $this->choices->find($data['id']);
        abort_if($choice === null, 404);

        return new JsonResponse($this->assistant->choose($choice));
    }
}
