@extends('layouts.app')
@section('title', 'Library Preferences')

@php
    $topicOptions = $subjects->flatMap(function ($subject) {
        return $subject->children->isNotEmpty() ? $subject->children : collect([$subject]);
    })->values()->map(fn ($subject) => [
        'id' => $subject->id,
        'label' => $subject->name,
        'key' => $subject->slug,
    ]);
@endphp

@section('content')
<style>
    [x-cloak] { display: none !important; }

    .library-onboarding {
        position: fixed;
        inset: 0;
        z-index: 80;
        overflow: hidden;
        color: #fff;
        background:
            linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px),
            radial-gradient(circle at 96% 8%, rgba(255,255,255,.10) 0 0, transparent 146px),
            radial-gradient(circle at 2% 49%, rgba(255,255,255,.06) 0 0, transparent 128px),
            radial-gradient(circle at 84% 78%, rgba(255,255,255,.05) 0 0, transparent 116px),
            linear-gradient(135deg, #3D5AF1 0%, #0A1566 100%);
        background-size: 42px 42px, 42px 42px, auto, auto, auto, auto;
    }

    .library-onboarding::before,
    .library-onboarding::after {
        content: "";
        position: absolute;
        border-radius: 999px;
        pointer-events: none;
    }

    .library-onboarding::before {
        top: -96px;
        right: -96px;
        width: 288px;
        height: 288px;
        background: rgba(255,255,255,.10);
        animation: floatCircle 7s ease-in-out infinite;
    }

    .library-onboarding::after {
        left: -80px;
        top: 34%;
        width: 224px;
        height: 224px;
        background: rgba(255,255,255,.06);
        animation: floatCircle 8s ease-in-out infinite reverse;
    }

    .onboarding-brand {
        position: absolute;
        left: 38px;
        top: 13px;
        z-index: 3;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .brand-mark {
        display: inline-flex;
        height: 34px;
        width: 34px;
        align-items: center;
        justify-content: center;
        border-radius: 14px;
        border: 1px solid rgba(255,255,255,.25);
        background: rgba(255,255,255,.12);
    }

    .onboarding-progress {
        position: absolute;
        left: 50%;
        top: 50px;
        z-index: 3;
        width: min(820px, calc(100vw - 48px));
        height: 5px;
        overflow: hidden;
        border-radius: 6px;
        background: rgba(255,255,255,.15);
        transform: translateX(-50%);
    }

    .onboarding-progress span {
        display: block;
        height: 100%;
        border-radius: 4px;
        background: #fff;
        transition: width 400ms ease-out;
    }

    .step-count {
        position: absolute;
        right: 38px;
        top: 19px;
        z-index: 3;
        font-size: 11px;
        font-weight: 800;
        color: rgba(255,255,255,.78);
    }

    .intro-wrap,
    .question-wrap {
        position: relative;
        z-index: 2;
        height: 100vh;
        overflow-y: auto;
    }

    .intro-inner {
        display: grid;
        min-height: 100vh;
        grid-template-columns: minmax(0, 1fr) minmax(280px, 420px);
        align-items: center;
        gap: 72px;
        width: min(910px, calc(100vw - 48px));
        margin: 0 auto;
        padding: 88px 0 72px;
    }

    .floating-tile {
        display: inline-flex;
        width: 112px;
        height: 112px;
        align-items: center;
        justify-content: center;
        border-radius: 28px;
        border: 1.5px solid rgba(255,255,255,.25);
        background: rgba(255,255,255,.15);
        animation: floatIcon 5s ease-in-out infinite;
    }

    .learning-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
        border-radius: 22px;
        border: 1px solid rgba(255,255,255,.22);
        background: rgba(255,255,255,.10);
        padding: 16px;
        backdrop-filter: blur(14px);
    }

    .learning-tile {
        --tile-border: #9FAEFF;
        --tile-icon: #3D5AF1;
        --tile-shadow: rgba(61,90,241,.22);
        --tile-bg-a: rgba(216,221,255,.94);
        --tile-bg-b: rgba(143,162,241,.86);
        position: relative;
        overflow: hidden;
        min-height: 136px;
        border-radius: 14px;
        border: 1px solid rgba(255,255,255,.16);
        background:
            linear-gradient(145deg, rgba(255,255,255,.18), rgba(255,255,255,.10));
        padding: 18px 14px;
        cursor: pointer;
        backdrop-filter: blur(12px);
        box-shadow: inset 0 1px 0 rgba(255,255,255,.12);
        transition: background 220ms ease, border-color 220ms ease, box-shadow 220ms ease, transform 220ms ease;
    }

    .learning-tile:nth-child(1) {
        --tile-border: #B69CFF;
        --tile-icon: #7C5CFF;
        --tile-shadow: rgba(124,92,255,.24);
        --tile-bg-a: rgba(226,218,255,.96);
        --tile-bg-b: rgba(171,151,238,.88);
    }

    .learning-tile:nth-child(2) {
        --tile-border: #66E5C6;
        --tile-icon: #00A884;
        --tile-shadow: rgba(0,168,132,.22);
        --tile-bg-a: rgba(204,247,238,.96);
        --tile-bg-b: rgba(136,210,198,.88);
    }

    .learning-tile:nth-child(3) {
        --tile-border: #FFD36A;
        --tile-icon: #D08A00;
        --tile-shadow: rgba(255,184,0,.24);
        --tile-bg-a: rgba(255,240,188,.96);
        --tile-bg-b: rgba(238,190,91,.88);
    }

    .learning-tile:nth-child(4) {
        --tile-border: #FF9FCE;
        --tile-icon: #E84D93;
        --tile-shadow: rgba(232,77,147,.24);
        --tile-bg-a: rgba(255,220,238,.96);
        --tile-bg-b: rgba(235,142,187,.88);
    }

    .learning-tile::before {
        content: "";
        position: absolute;
        inset: -45% -80%;
        z-index: 0;
        background: linear-gradient(
            115deg,
            transparent 42%,
            rgba(255,255,255,.34) 49%,
            rgba(255,255,255,.66) 50%,
            rgba(255,255,255,.30) 51%,
            transparent 58%
        );
        opacity: 0;
        transform: translateX(58%);
        pointer-events: none;
    }

    .learning-tile > * {
        position: relative;
        z-index: 1;
    }

    .learning-icon {
        color: #fff;
        transition: background 220ms ease, border-color 220ms ease, color 220ms ease, transform 220ms ease;
    }

    .learning-title,
    .learning-copy {
        transition: color 220ms ease;
    }

    .learning-tile:hover,
    .learning-tile.is-leaving {
        border-color: var(--tile-border);
        background:
            linear-gradient(145deg, var(--tile-bg-a), var(--tile-bg-b));
        box-shadow: 0 16px 30px var(--tile-shadow), inset 0 1px 0 rgba(255,255,255,.42);
        transform: translateY(-2px);
    }

    .learning-tile.is-entering::before {
        animation: learningSlashIn 620ms ease-out forwards;
    }

    .learning-tile.is-leaving::before {
        animation: learningSlashOut 620ms ease-out forwards;
    }

    .learning-tile:hover .learning-icon,
    .learning-tile.is-leaving .learning-icon {
        border-color: var(--tile-border);
        background: #fff;
        color: var(--tile-icon);
        transform: translateY(-1px);
    }

    .learning-tile:hover .learning-title,
    .learning-tile.is-leaving .learning-title {
        color: #07111F;
    }

    .learning-tile:hover .learning-copy,
    .learning-tile.is-leaving .learning-copy {
        color: #203245;
    }

    .question-inner {
        width: min(718px, calc(100vw - 48px));
        margin: 0 auto;
        padding: 64px 0 112px;
    }

    .question-badge {
        display: inline-flex;
        align-items: center;
        gap: 10px;
        font-size: 11px;
        font-weight: 800;
        color: rgba(255,255,255,.78);
    }

    .question-badge span:first-child {
        display: inline-flex;
        height: 34px;
        width: 34px;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: rgba(255,255,255,.13);
        color: #fff;
    }

    .option-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }

    .option-card,
    .chip-option {
        border: 0;
        color: #fff;
        transition: background 150ms ease, color 150ms ease, transform 150ms ease;
    }

    .option-card {
        display: flex;
        min-height: 84px;
        width: 100%;
        align-items: flex-start;
        gap: 14px;
        border-radius: 14px;
        background: rgba(255,255,255,.10);
        padding: 16px;
        text-align: left;
    }

    .option-card:hover,
    .chip-option:hover {
        transform: translateY(-1px);
        background: rgba(255,255,255,.16);
    }

    .option-card.is-selected,
    .chip-option.is-selected {
        background: #fff;
        color: #111827;
    }

    .option-letter {
        display: inline-flex;
        height: 30px;
        width: 30px;
        flex: 0 0 30px;
        align-items: center;
        justify-content: center;
        border-radius: 10px;
        background: rgba(255,255,255,.12);
        font-size: 12px;
        font-weight: 900;
    }

    .is-selected .option-letter {
        color: #3D5AF1;
        background: #E5F0FF;
    }

    .chip-cloud {
        display: flex;
        flex-wrap: wrap;
        gap: 14px;
    }

    .chip-option {
        min-height: 52px;
        border-radius: 26px;
        background: rgba(255,255,255,.12);
        padding: 0 18px;
        font-size: 14px;
        font-weight: 800;
    }

    .bottom-hint {
        position: absolute;
        left: 50%;
        bottom: 28px;
        z-index: 4;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border-radius: 20px;
        background: rgba(0,0,0,.18);
        padding: 8px 16px;
        color: rgba(255,255,255,.45);
        font-size: 12px;
        font-weight: 500;
        transform: translateX(-50%);
    }

    .continue-cta {
        position: absolute;
        right: max(20px, calc((100vw - 718px) / 2));
        bottom: 32px;
        z-index: 4;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        border: 0;
        background: transparent;
        color: #fff;
        font-size: 15px;
        font-weight: 900;
    }

    .select-hint {
        position: absolute;
        left: 50%;
        bottom: 86px;
        z-index: 5;
        border-radius: 20px;
        background: #fff;
        padding: 10px 16px;
        color: #3D5AF1;
        font-size: 12px;
        font-weight: 900;
        box-shadow: 0 14px 34px rgba(0,0,0,.12);
        transform: translateX(-50%);
    }

    .saving-overlay {
        position: absolute;
        inset: 0;
        z-index: 10;
        display: grid;
        place-items: center;
        background:
            linear-gradient(rgba(255,255,255,.045) 1px, transparent 1px),
            linear-gradient(90deg, rgba(255,255,255,.045) 1px, transparent 1px),
            radial-gradient(circle at 92% 8%, rgba(255,255,255,.10) 0 0, transparent 142px),
            radial-gradient(circle at 1% 48%, rgba(255,255,255,.06) 0 0, transparent 116px),
            radial-gradient(circle at 84% 78%, rgba(255,255,255,.05) 0 0, transparent 96px),
            linear-gradient(135deg, #3D5AF1 0%, #0A1566 100%);
        background-size: 42px 42px, 42px 42px, auto, auto, auto, auto;
    }

    .loader-tile {
        display: inline-flex;
        height: 76px;
        width: 76px;
        align-items: center;
        justify-content: center;
        border-radius: 26px;
        border: 1px solid rgba(255,255,255,.16);
        background: rgba(255,255,255,.12);
        box-shadow: 0 12px 24px rgba(0,0,0,.10);
    }

    .loader-spin { animation: spin 1100ms linear infinite; }

    .dot {
        display: inline-block;
        width: 7px;
        height: 7px;
        margin: 0 4px;
        border-radius: 999px;
        background: rgba(255,255,255,.85);
        animation: pulseDot 1100ms ease-in-out infinite;
    }

    .dot:nth-child(2) { animation-delay: 140ms; }
    .dot:nth-child(3) { animation-delay: 280ms; }

    @keyframes floatIcon {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-7px); }
    }

    @keyframes floatCircle {
        0%, 100% { transform: translate(0, 0); }
        50% { transform: translate(16px, 10px); }
    }

    @keyframes spin { to { transform: rotate(360deg); } }

    @keyframes learningSlashIn {
        0% {
            opacity: 0;
            transform: translateX(-58%);
        }
        18% {
            opacity: 1;
        }
        72% {
            opacity: .85;
        }
        100% {
            opacity: 0;
            transform: translateX(58%);
        }
    }

    @keyframes learningSlashOut {
        0% {
            opacity: 0;
            transform: translateX(58%);
        }
        18% {
            opacity: 1;
        }
        72% {
            opacity: .85;
        }
        100% {
            opacity: 0;
            transform: translateX(-58%);
        }
    }

    @keyframes pulseDot {
        0%, 100% { opacity: .45; transform: scale(.78); }
        50% { opacity: .9; transform: scale(1); }
    }

    @media (max-width: 760px) {
        .onboarding-brand { left: 20px; }
        .step-count { right: 20px; }
        .onboarding-progress { top: 58px; }
        .intro-inner {
            display: flex;
            min-height: 100vh;
            flex-direction: column;
            justify-content: center;
            gap: 34px;
            padding-top: 104px;
        }
        .learning-grid,
        .option-grid { grid-template-columns: 1fr; }
        .question-inner { padding-top: 92px; }
        .continue-cta {
            right: 20px;
            bottom: 24px;
        }
        .bottom-hint { display: none; }
    }
</style>

<div
    class="library-onboarding"
    x-data="libraryPreferenceOnboarding({
        topicOptions: @js($topicOptions),
        selectedSubjectIds: @js($selectedSubjectIds),
    })"
    @keydown.window.arrow-left.prevent="goBack()"
    @keydown.window.arrow-right.prevent="attemptForward()"
    @touchstart.passive="touchStart = $event.changedTouches[0].clientX"
    @touchend.passive="handleSwipe($event.changedTouches[0].clientX)"
>
    <form x-ref="form" method="POST" action="{{ route('onboarding.subjects.store') }}">
        @csrf
        <template x-for="id in [...answers.topics]" :key="`topic-${id}`">
            <input type="hidden" name="subject_ids[]" :value="id">
        </template>
        <input type="hidden" name="favorite_genres" :value="JSON.stringify([...answers.genres])">
        <input type="hidden" name="reading_goals" :value="JSON.stringify([...answers.goals])">
        <input type="hidden" name="formats" :value="JSON.stringify([...answers.formats])">
        <input type="hidden" name="language" :value="answers.language || ''">
        <input type="hidden" name="difficulty_preference" :value="answers.difficulty || ''">
        <input type="hidden" name="recommendation_style" :value="answers.style || ''">
    </form>

    <div class="onboarding-brand">
        <span class="brand-mark" aria-hidden="true">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.25v13m0-13C10.83 5.48 9.25 5 7.5 5S4.17 5.48 3 6.25v13C4.17 18.48 5.75 18 7.5 18s3.33.48 4.5 1.25m0-13C13.17 5.48 14.75 5 16.5 5s3.33.48 4.5 1.25v13C19.83 18.48 18.25 18 16.5 18s-3.33.48-4.5 1.25" />
            </svg>
        </span>
        <span>
            <span class="block text-xs font-black leading-none">Bleu Open Library</span>
            <span class="block text-[10px] font-semibold text-white/70">Library onboarding</span>
        </span>
    </div>

    <div class="step-count" x-text="intro ? 'Step 1 of 2' : `Question ${current + 1}/${steps.length}`"></div>

    <template x-if="!intro">
        <div class="onboarding-progress" aria-label="Library preference progress">
            <span :style="`width: ${progress()}%`"></span>
        </div>
    </template>

    <template x-if="intro">
        <section class="intro-wrap">
            <div class="intro-inner">
                <div>
                    <div class="floating-tile mb-7" aria-hidden="true">
                        <svg class="h-14 w-14" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75v10.5m-5.25-9.1A7.5 7.5 0 0 1 12 6.75a7.5 7.5 0 0 1 5.25 1.4m-10.5 0v10.1A7.5 7.5 0 0 1 12 16.75a7.5 7.5 0 0 1 5.25 1.5V8.15" />
                        </svg>
                    </div>
                    <p class="text-[13px] font-semibold text-white/70">One quick setup</p>
                    <h1 class="mt-3 max-w-lg text-[42px] font-black leading-[1.05] tracking-normal text-white">
                        Personalize Your Library
                    </h1>
                    <p class="mt-5 max-w-xl text-[15px] font-medium leading-[1.6] text-white/75">
                        Tell us what you like to read so Bleu Open Library can recommend books, topics, and resources that fit you.
                    </p>
                    <p class="mt-7 flex items-center gap-2 text-xs font-bold text-white/80">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6l4 2m5-2a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                        </svg>
                        Takes about 1 minute
                    </p>
                    <button type="button" @click="start()" class="mt-7 inline-flex min-h-10 items-center gap-2 rounded-xl bg-white px-5 text-sm font-black text-[#3D5AF1] transition hover:scale-[1.01]">
                        Start
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                        </svg>
                    </button>
                </div>

                <div class="learning-grid" aria-label="Preference categories">
                    <template x-for="tile in introTiles" :key="tile.title">
                        <div class="learning-tile" @mouseenter="cardEnter($event.currentTarget)" @mouseleave="cardLeave($event.currentTarget)">
                            <span class="learning-icon mb-8 inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/25 bg-white/12">
                                <span x-html="tile.icon"></span>
                            </span>
                            <h2 class="learning-title text-sm font-black text-white" x-text="tile.title"></h2>
                            <p class="learning-copy mt-2 text-xs font-semibold leading-5 text-white/70" x-text="tile.body"></p>
                        </div>
                    </template>
                </div>
            </div>
        </section>
    </template>

    <template x-if="!intro">
        <section class="question-wrap">
            <div class="question-inner">
                <div class="question-badge">
                    <span>Q</span>
                    <span x-text="`${steps[current].label} ${current + 1} of 7`"></span>
                </div>

                <h1 class="mt-7 text-[22px] font-bold leading-[1.35] tracking-normal text-white sm:text-[26px]" x-text="steps[current].question"></h1>

                <template x-if="steps[current].type === 'multi'">
                    <div class="mt-8">
                        <div class="chip-cloud">
                            <template x-for="option in steps[current].options" :key="option.key">
                                <button type="button" class="chip-option" :class="{ 'is-selected': hasMulti(option) }" @click="toggleMulti(option)" x-text="option.label"></button>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="steps[current].type === 'single'">
                    <div class="mt-8 option-grid">
                        <template x-for="(option, index) in steps[current].options" :key="option.key">
                            <button type="button" class="option-card" :class="{ 'is-selected': selectedSingle() === option.key }" @click="chooseSingle(option)">
                                <span class="option-letter" x-text="letters[index]"></span>
                                <span class="pt-1 text-[14px] font-bold leading-[1.45]" x-text="option.label"></span>
                            </button>
                        </template>
                    </div>
                </template>
            </div>

            <div class="bottom-hint" x-show="current < steps.length - 1">
                <svg class="h-[15px] w-[15px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7 8h10M7 16h10m-7-4h11M4 12l3-3m-3 3 3 3" />
                </svg>
                Swipe left and right to navigate
            </div>

            <div class="select-hint" x-cloak x-show="showSelectHint" x-transition.opacity>
                Select an option to continue
            </div>

            <button type="button" class="continue-cta" x-show="canAdvance()" @click="attemptForward()">
                <span x-text="current === steps.length - 1 ? `Let's Go` : 'Continue'"></span>
                <svg class="h-[18px] w-[18px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m9 5 7 7-7 7" />
                </svg>
            </button>
        </section>
    </template>

    <div class="saving-overlay" x-cloak x-show="submitting" x-transition.opacity>
        <div class="text-center">
            <div class="loader-tile mx-auto">
                <svg class="loader-spin h-[34px] w-[34px]" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3a9 9 0 1 0 9 9" />
                </svg>
            </div>
            <h2 class="mt-9 text-[28px] font-black leading-[1.12] text-white">Building your<br>Library Profile</h2>
            <p class="mt-4 text-xs font-semibold leading-[1.5] text-white/75">Saving your preferences and tuning recommendations for you...</p>
            <div class="mt-5" aria-hidden="true"><span class="dot"></span><span class="dot"></span><span class="dot"></span></div>
        </div>
    </div>
</div>

<script>
    function libraryPreferenceOnboarding(config) {
        // Only use real DB subject options — never fall back to string IDs that fail integer validation.
        const topicOptions = (config.topicOptions || []).filter(o => Number.isInteger(o.id) || /^\d+$/.test(String(o.id)));

        return {
            intro: true,
            current: 0,
            submitting: false,
            showSelectHint: false,
            hintTimer: null,
            touchStart: null,
            letters: ['A', 'B', 'C', 'D', 'E', 'F'],
            introTiles: [
                { title: 'Genres', body: 'Start with stories, topics, and styles you already enjoy.', icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20M4 4.5A2.5 2.5 0 0 1 6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15Z" /></svg>' },
                { title: 'Topics', body: 'Tune recommendations toward school subjects and curiosities.', icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v12m6-6H6" /></svg>' },
                { title: 'Formats', body: 'Match physical books, digital reads, and quick study resources.', icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M8 6h13M8 12h13M8 18h13M3 6h.01M3 12h.01M3 18h.01" /></svg>' },
                { title: 'Comfort', body: 'Balance familiar picks with a little challenge when you want it.', icon: '<svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m12 3 3 6 6 .9-4.5 4.3 1.1 6.1L12 17.4l-5.6 2.9 1.1-6.1L3 9.9 9 9l3-6Z" /></svg>' },
            ],
            answers: {
                genres: new Set(),
                topics: new Set((config.selectedSubjectIds || []).map(String)),
                goals: new Set(),
                formats: new Set(),
                language: null,
                difficulty: null,
                style: null,
            },
            steps: [
                {
                    label: 'Genres',
                    type: 'multi',
                    field: 'genres',
                    question: 'What kinds of books do you enjoy?',
                    options: ['Fiction', 'Mystery', 'Fantasy', 'Science', 'History', 'Biography', 'Comics', 'Technology', 'Poetry', 'Study guides'].map(label => ({ key: label.toLowerCase().replaceAll(' ', '_'), label })),
                },
                // Topics step is only included when the DB actually has subjects with integer IDs.
                // Omitting it prevents string-ID fallback values from being submitted and failing validation.
                ...(topicOptions.length > 0 ? [{
                    label: 'Topics',
                    type: 'multi',
                    field: 'topics',
                    question: 'Which subjects or topics should we recommend more often?',
                    options: topicOptions.map(option => ({ key: String(option.id), label: option.label })),
                }] : []),
                {
                    label: 'Goals',
                    type: 'multi',
                    field: 'goals',
                    question: 'What are you reading for right now?',
                    options: [
                        ['assignments', 'For class assignments'],
                        ['improve_grades', 'To improve my grades'],
                        ['for_fun', 'For fun'],
                        ['learn_skill', 'To learn a skill'],
                        ['quizzes', 'To prepare for quizzes'],
                        ['explore', 'To explore new topics'],
                    ].map(([key, label]) => ({ key, label })),
                },
                {
                    label: 'Formats',
                    type: 'multi',
                    field: 'formats',
                    question: 'How do you prefer to read?',
                    options: [
                        ['physical', 'Physical books'],
                        ['ebook', 'E-books'],
                        ['short_reads', 'Short reads'],
                        ['long_reads', 'Long reads'],
                        ['any', 'Any format is fine'],
                    ].map(([key, label]) => ({ key, label })),
                },
                {
                    label: 'Language',
                    type: 'single',
                    field: 'language',
                    question: 'Which language do you prefer for recommendations?',
                    options: [
                        ['english', 'English'],
                        ['filipino', 'Filipino'],
                        ['bilingual', 'Bilingual'],
                        ['any', 'Any language is fine'],
                    ].map(([key, label]) => ({ key, label })),
                },
                {
                    label: 'Comfort',
                    type: 'single',
                    field: 'difficulty',
                    question: 'What reading level feels right for you?',
                    options: [
                        ['easy', 'Easy and familiar'],
                        ['balanced', 'Balanced'],
                        ['challenging', 'A little challenging'],
                        ['advanced', 'Challenge me'],
                    ].map(([key, label]) => ({ key, label })),
                },
                {
                    label: 'Style',
                    type: 'single',
                    field: 'style',
                    question: 'How adventurous should your recommendations be?',
                    options: [
                        ['familiar', 'Familiar picks'],
                        ['balanced_mix', 'Balanced mix'],
                        ['discovery', 'Surprise me'],
                        ['study_focused', 'Study-focused'],
                    ].map(([key, label]) => ({ key, label })),
                },
            ],
            start() {
                this.intro = false;
            },
            cardEnter(card) {
                card.classList.remove('is-leaving', 'is-entering');
                void card.offsetWidth;
                card.classList.add('is-entering');
            },
            cardLeave(card) {
                card.classList.remove('is-entering', 'is-leaving');
                void card.offsetWidth;
                card.classList.add('is-leaving');
                window.setTimeout(() => card.classList.remove('is-leaving'), 620);
            },
            progress() {
                return ((this.current + 1) / this.steps.length) * 100;
            },
            activeStep() {
                return this.steps[this.current];
            },
            hasMulti(option) {
                const value = this.answers[this.activeStep().field];
                return value instanceof Set && value.has(String(option.key));
            },
            toggleMulti(option) {
                const set = this.answers[this.activeStep().field];
                if (!(set instanceof Set)) return;
                const key = String(option.key);
                set.has(key) ? set.delete(key) : set.add(key);
            },
            selectedSingle() {
                return this.answers[this.activeStep().field];
            },
            chooseSingle(option) {
                this.answers[this.activeStep().field] = option.key;
                window.setTimeout(() => this.attemptForward(), 180);
            },
            canAdvance() {
                const step = this.activeStep();
                const value = this.answers[step.field];
                return step.type === 'multi' ? (value instanceof Set && value.size > 0) : value !== null;
            },
            attemptForward() {
                if (this.intro) {
                    this.start();
                    return;
                }

                if (!this.canAdvance()) {
                    this.nudgeSelection();
                    return;
                }

                if (this.current === this.steps.length - 1) {
                    this.submit();
                    return;
                }

                this.current += 1;
            },
            goBack() {
                if (!this.intro && this.current > 0) {
                    this.current -= 1;
                    return;
                }

                if (!this.intro && this.current === 0) {
                    this.intro = true;
                }
            },
            handleSwipe(endX) {
                if (this.touchStart === null) return;

                const distance = endX - this.touchStart;
                this.touchStart = null;

                if (Math.abs(distance) < window.innerWidth * 0.3) return;
                distance < 0 ? this.attemptForward() : this.goBack();
            },
            nudgeSelection() {
                this.showSelectHint = true;
                clearTimeout(this.hintTimer);
                this.hintTimer = setTimeout(() => this.showSelectHint = false, 1500);
            },
            submit() {
                this.submitting = true;
                window.setTimeout(() => this.$refs.form.submit(), 850);
            },
        };
    }
</script>
@endsection
