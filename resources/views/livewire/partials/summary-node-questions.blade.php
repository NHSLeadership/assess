@php
    $nodeQuestions = $node->questions
        ->filter(fn ($q) => array_key_exists($q->id, $resolvedTexts));
@endphp

@if ($nodeQuestions->count())
    <ul class="nhsuk-task-list nhsuk-list--border">
        @foreach ($nodeQuestions as $question)
            @php
                $response = $responses
                    ->firstWhere('question_id', $question->id);
            @endphp

            <li class="nhsuk-task-list__item nhsuk-task-list__item--with-link nhsuk-u-padding-left-2">
                <div class="nhsuk-task-list__name-and-hint nhsuk-u-width-three-quarters">

                    {{-- Title --}}
                    @if($isSubmitted)
                        <strong>{!! \App\Support\SafeHtml::clean($question->title) !!}</strong>
                    @else
                        <a href="#" wire:click.prevent="editAnswer({{ $question->node_id }})"
                           class="nhsuk-link nhsuk-task-list__link">
                            <strong>{!! \App\Support\SafeHtml::clean($question->title) !!}</strong>
                            <span class="nhsuk-u-visually-hidden">Edit this answer</span>
                        </a>
                    @endif

                    <br>

                    {{-- Question text --}}
                    {!! \App\Support\SafeHtml::clean($resolvedTexts[$question->id] ?? $question->text) !!}

                    {{-- Response (if exists) --}}
                    @if ($response)
                        @php $type = $question->response_type; @endphp

                        @if ($type === \App\Enums\ResponseType::TYPE_TEXTAREA->value)
                            <div class="nhsuk-task-list__hint">
                                {{ $response->textarea }}
                            </div>

                        @elseif ($type === \App\Enums\ResponseType::TYPE_SCALE->value)
                            <div class="nhsuk-task-list__hint">
                                <strong class="nhsuk-tag nhsuk-tag--blue">
                                    {{ $response->scaleOption->label }}
                                    {{ $response->scaleOption->description ? ' - ' . $response->scaleOption->description : '' }}
                                </strong>
                            </div>
                        @endif

                    @else
                        {{-- No response yet --}}
                        <div class="nhsuk-task-list__hint nhsuk-u-secondary-text-color">
                            <em>No answer provided</em>
                        </div>
                    @endif

                </div>
            </li>
        @endforeach
    </ul>
@endif
