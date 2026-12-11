<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>
        @if($totalRaters == 0)
            Self-assessment report
        @else
            360 assessment report
        @endif
    </title>

    <style>
        html {
            background-color: #d8dde0;
            font-family:
                    Frutiger W01,
                    arial,
                    sans-serif;
            overflow-y: scroll;
        }

        @media print {
            html, body {
                background: white !important;
            }
        }

        /* PDF / Gotenberg behaviour */
        @media print {
            .image-adjust {
                max-width: 70%;
                max-height: 300px;
                height: auto;
                display: block;
                margin: 16px auto;
            }
        }


        h1 { margin: 0 0 10px 0 !important; }
        h2 { margin: 0 0 10px 0 !important; }
        h3 { margin: 0 0 10px 0 !important; }
        h4 { margin: 0 0 10px 0 !important; }

        .section { margin-bottom: 25px;}
        .align-center { text-align: center; }
        .bar-chart-img, .radar-img { max-width: 100%; margin-bottom: 50px; }

        .task-list { list-style: none; padding: 0; margin: 0; }
        .task-item { padding: 10px 0; border-bottom: 1px solid #ccc; }
        .tag { display: inline-block; padding: 3px 8px; color: white; border-radius: 3px; }
        .page-break { page-break-after: always; }
        .signpost-title { margin-top: 20px !important; }


        @page {
            margin-top: 120px;   /* header height + breathing room */
            margin-bottom: 50px;
        }


        .padding-8 {
            padding: 8px;
        }

        .answer-background {
            background-color: #ccdff1;
            color: #004281;
            border-color: #004281;
        }

        .radar-img, .bar-chart-img {
            max-width: 100%;
        }

        canvas {
            transform: scale(1.4);
            transform-origin: top left;
            image-rendering: crisp-edges;
        }


        li p {
            margin: 0 !important;
            padding: 0 !important;
            display: inline; /* critical for Dompdf */
        }

        @media print {
            .bar-chart-img {
                max-width: 100%;
                max-height: 700px;
                height: auto;
                display: block;
                margin: 20px auto;
                page-break-inside: avoid;
                page-break-before: avoid;
            }

            h2, h3 {
                page-break-after: avoid;
            }
        }

    </style>
</head>

<body>

@php
    $barCharts  = $barCharts ?? [];
    $barImages  = $barImages ?? [];
    $radarImage = $radarImage ?? null;
    $responses  = collect($responses ?? []);
    $nodes      = collect($nodes ?? []);
    $framework  = $framework ?? null;
    $assessment = $assessment ?? null;
    $rater      = $rater ?? null;
@endphp



    @if (!empty($framework))
        <h1>{{ data_get($framework, 'name') }}</h1>
        <h2>
            @if($totalRaters == 0)
                Self-assessment report
            @else
                360 assessment report
            @endif
        </h2>
    @endif

    <strong>For: {{ Auth()?->user()?->name ?? '' }}</strong>
    @php
        if (!empty(Auth()?->user()?->user_id)) {
    @endphp
    <br>
    <strong>{{ __('branding.profile_id_lower') }}: {{ Auth()?->user()?->user_id ?? '' }}</strong>
    @php
        }
    @endphp
    <br>
    <strong>
        Self-assessment completed: {{ $assessment ? \Carbon\Carbon::parse(data_get($assessment, 'submitted_at'))->format('j F Y') : '' }}
    </strong>
    <br>
    <strong>
        {{ $variantAttributeLabel }}
    </strong>
    <br><br>

    @if(filled(data_get($framework, 'report_intro')))
        <p>{!! \App\Support\SafeHtml::clean(data_get($framework, 'report_intro')) !!}</p>
    @endif

    @if(filled($frameworkCustomHtml))
        <div class="page-break"></div>
        <div>{!! $frameworkCustomHtml !!}</div>
    @endif


    @if (!empty($radarImage))
        <div class="page-break"></div>
        <h2>Results</h2>
        <h3>Scores for all standards</h3>
        <br>
        <div class="section align-center">
            <img
                    src="{{ $radarImage }}"
                    class="radar-img"
                    alt="Radar chart"
                    @if ($isMobile) style="width: 500px; height: auto; display: block; margin: 0 auto;" @else style="max-height: 600px;max-width: 900px;" @endif
            >
        </div>
    @endif

    @foreach ($nodes as $node)

        {{-- SECTION (top-level) --}}
        @if (empty($node->parent_id))
            <div class="page-break"></div>

            <div class="section">
                <div class="padding-8">
                    <h2 style="background-color: {{ \App\Enums\NodeColour::from($node->colour)?->hex() ?? 'red' }}; padding:8px; display: inline-block; margin-top: 0px; margin-bottom: 0px; text-align: left;">
                        {{ config('app.show_node_type_prefix') && $node?->type?->name ? $node->type->name . ': ' : '' }}
                        {{ $node->name }}
                    </h2>
                </div>

                {{-- BAR CHART --}}
                @php
                    $chart = collect($barCharts)->firstWhere('node_id', $node->id);
                @endphp

                @if ($chart && !empty(data_get($barImages, $chart['id'])))
                    <h5>Bar chart of standards in area</h5>
                    <img src="{{ data_get($barImages, $chart['id']) }}" class="bar-chart-img" alt="Bar chart">
                @endif

                @php

                    $groupColumns = collect();

                    $standards = $nodes
                        ->where('parent_id', $node->id);

                    foreach ($standards as $standard) {

                        $standardFeedback = $raterFeedback->get($standard->id);

                        foreach (data_get($standardFeedback, 'groups', []) as $groupName => $groupData) {
                            $groupColumns->put($groupName, true);
                        }
                    }

                @endphp

                @if($groupColumns->isNotEmpty())

                    <h4>Group breakdown</h4>

                    <table width="100%" border="1" cellspacing="0" cellpadding="5">

                        <thead>
                        <tr>
                            <th>Standard</th>

                            @foreach($groupColumns as $groupName => $unused)
                                <th>{{ $groupName }}</th>
                            @endforeach
                        </tr>
                        </thead>

                        <tbody>

                        @foreach($standards as $standard)

                            @php
                                $standardFeedback = $raterFeedback->get($standard->id);
                            @endphp

                            <tr>

                                <td>{{ $standard->name }}</td>

                                @foreach($groupColumns as $groupName => $unused)

                                    @php
                                        $groupAverage = data_get(
                                            $standardFeedback,
                                            'groups.' . $groupName . '.average'
                                        );
                                    @endphp

                                    <td>
                                        {{ $groupAverage !== null
                                            ? $reportService->scoreLabel($groupAverage)
                                            : '—'
                                        }}
                                    </td>

                                @endforeach

                            </tr>

                        @endforeach

                        </tbody>

                    </table>

                @endif

            </div>

            {{-- SUBSECTION (has children) --}}
        @elseif ($node->children && $node->children->count())
            @php
                $chart = collect($barCharts)
                    ->firstWhere('node_id', $node->id);
            @endphp
            {{-- Each chart starts on a new page with its heading --}}
            <div style="margin-top: 12px; display: block; {{ $chart && !empty(data_get($barImages, $chart['id'])) ? 'page-break-before: always;' : '' }}">
                <h3 style="margin-bottom: 0px; text-align: left;">
                    {{ config('app.show_node_type_prefix') && $node?->type?->name ? $node->type->name . ': ' : '' }}
                    {{ $node->name }}
                </h3>
            </div>
            @if ($chart && !empty(data_get($barImages, $chart['id'])))
                <h4>Bar chart of competencies in standard</h4>
                <img src="{{ data_get($barImages, $chart['id']) }}" class="bar-chart-img" alt="Bar chart">
            @endif

        @endif


        {{-- ALWAYS SHOW SIGNPOSTS OR RESPONSES BELOW --}}
        @php
            $nodeSignposts = data_get($signposts, $node->id, []);
            $nodeResponses = $responses->filter(fn($r) => data_get($r, 'question.node_id') == $node->id);
            $nodeRaterComments = $raterComments->get($node->id);
        @endphp


        {{-- LEAF NODE RESPONSES --}}
        @if (
            $node->children->isEmpty()
            && $nodeResponses
            && $nodeResponses->count()
        )
            <ul class="task-list">
                @foreach ($nodeResponses as $response)
                    <li class="task-item">
                        <strong>{{ data_get($response, 'question.node.name') }}</strong><br>

                        {!! \App\Support\SafeHtml::clean(\App\Services\QuestionTextResolver::textFor(
                                $assessment,
                                $rater?->pivot,
                                data_get($response, 'question.id')
                            ) ?? data_get($response, 'question.hint')) !!}

                        @if (data_get($response, 'question.response_type') === \App\Enums\ResponseType::TYPE_TEXTAREA->value)
                            <div style="margin-top: 5px;">{{ data_get($response, 'textarea') }}</div>
                        @endif
                        @if (data_get($response, 'question.response_type') === \App\Enums\ResponseType::TYPE_SCALE->value)
                            <div style="margin-top: 5px;">
                                <strong class="tag answer-background">{{ $response->scaleOption?->label }} {{ !empty($response->scaleOption?->description) ? ' - ' . $response->scaleOption->description : '' }}</strong>
                            </div>
                            @if(!empty(data_get($response, 'textarea')))
                                <div style="margin-top: 5px;">
                                    <strong>{{ __('pages.summary.reflection-label') }}</strong>
                                    <br>
                                    {{ data_get($response, 'textarea') }}
                                </div>
                            @endif
                        @endif
                        @if ($loop->last && $nodeRaterComments && $nodeRaterComments->isNotEmpty())
                            <div style="margin-top: 16px;">
                                <strong>360 feedback:</strong>
                                @foreach ($nodeRaterComments as $comment)
                                    <div style="margin-top: 5px;">{{ $comment }}</div>
                                @endforeach
                            </div>
                        @endif
                        {{-- Show the node signpost once, inside the question LI --}}
                        @if ($loop->first && !empty($nodeSignposts))
                            <x-signpost-banner
                                    :signposts="$nodeSignposts"
                                    title="Development resources"
                                    :banner-id="$node->id"
                                    :pdf="true"
                            />
                        @endif
                    </li>
                @endforeach
            </ul>
        @elseif ($node->children->isEmpty() && $nodeRaterComments && $nodeRaterComments->isNotEmpty())
            {{-- Competency answered only by external assessors --}}
            <ul class="task-list">
                <li class="task-item">
                    <strong>{{ $node->name }}</strong>
                    <div style="margin-top: 16px;">
                        <strong>360 feedback:</strong>
                        @foreach ($nodeRaterComments as $comment)
                            <div style="margin-top: 5px;">{{ $comment }}</div>
                        @endforeach
                    </div>
                    @if (!empty($nodeSignposts))
                        <x-signpost-banner
                                :signposts="$nodeSignposts"
                                title="Development resources"
                                :banner-id="$node->id"
                                :pdf="true"
                        />
                    @endif
                </li>
            </ul>
        @elseif (
             !empty($nodeSignposts)
        )
            {{-- Non-leaf nodes have no question LI --}}
            <x-signpost-banner
                    :signposts="$nodeSignposts"
                    title="Development resources"
                    :banner-id="$node->id"
                    :pdf="true"
            />
        @endif

        @php
            // External assessors' comments on the whole standard, shown after its last competency
            $standardRaterComments = $node->children->isEmpty() && $node->parent_id
                && $nodes->where('parent_id', $node->parent_id)->last()?->id === $node->id
                    ? $raterComments->get($node->parent_id)
                    : null;
        @endphp
        @if ($standardRaterComments && $standardRaterComments->isNotEmpty())
            <div style="margin: 10px 0; padding-left: 10px; border-left: 4px solid #005eb8;">
                <strong>360 feedback on {{ $node->parent->name }}:</strong>
                @foreach ($standardRaterComments as $comment)
                    <div style="margin-top: 5px;">{{ $comment }}</div>
                @endforeach
            </div>
        @endif
    @endforeach

    <section id="report-end-text">
        @if (!empty(data_get($framework, 'report_ending')))
            <div class="page-break"></div>
            {!! \App\Support\SafeHtml::clean(data_get($framework, 'report_ending')) !!}
        @endif
    </section>


    {{-- REPEATING FOOTER --}}
    <footer style="bottom: 0; left: 0; right: 0; height: 30px; text-align: center;">

    </footer>
</body>
</html>
