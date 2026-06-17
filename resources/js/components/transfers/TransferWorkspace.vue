<script setup lang="ts">
import {
    AlertCircle,
    CheckCircle2,
    FileText,
    LoaderCircle,
    Search,
    Sparkles,
    UploadCloud,
} from 'lucide-vue-next';
import { computed, nextTick, onMounted, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import TransferController from '@/actions/App/Http/Controllers/TransferController';
import InputError from '@/components/InputError.vue';
import { Alert, AlertDescription, AlertTitle } from '@/components/ui/alert';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';

type StudentInfo = {
    name: string;
    faculty: string;
    major: string;
};

type TranscriptComparisonResult = {
    student: StudentInfo;
    subjects_extracted: string[];
    matched_subjects: string[];
    missing_in_new_university: string[];
    extra_in_new_university: { name: string; is_repeated: boolean }[];
    semester_breakdown: {
        semester: number;
        course: number;
        extracted_count: number;
        matched_count: number;
        missing_count: number;
        extra_count: number;
        extracted_subjects: string[];
        matched_subjects: string[];
        missing_subjects: string[];
        extra_subjects: string[];
    }[];
    debug_excerpt?: string | null;
    debug_extraction?: {
        prepared_text: string;
        prepared_lines: string[];
        extracted_subjects: string[];
    } | null;
};

type FilterCatalogEntry = {
    major: string;
    education_form: string;
    course: number;
};

type ValidationErrors = Partial<
    Record<'pdf' | 'major' | 'education_form' | 'course', string[]>
>;

const selectedFile = ref<File | null>(null);
const fileInput = ref<HTMLInputElement | null>(null);
const selectedMajor = ref('');
const selectedEducationForm = ref('');
const selectedCourse = ref('');
const dragActive = ref(false);
const isSubmitting = ref(false);
const isLoadingFilters = ref(true);
const requestError = ref('');
const filterRequestError = ref('');
const validationErrors = ref<ValidationErrors>({});
const result = ref<TranscriptComparisonResult | null>(null);
const resultsSection = ref<HTMLElement | null>(null);
const filterCatalog = ref<FilterCatalogEntry[]>([]);
const isModalOpen = ref(false);
const modalTitle = ref('');
const modalSubjects = ref<string[]>([]);
const validationSummary = computed(() =>
    Object.values(validationErrors.value).flat().filter(Boolean),
);

const summaryCards = computed(() => {
    if (!result.value) {
        return [];
    }

    return [
        {
            label: 'Ajratilgan fanlar',
            value: result.value.subjects_extracted.length,
            tone: 'border-slate-200 bg-white text-slate-900',
        },
        {
            label: 'Mos kelganlar',
            value: result.value.matched_subjects.length,
            tone: 'border-emerald-200 bg-emerald-50 text-emerald-800',
        },
        {
            label: 'Talaba oqigan lekin kuafda oqitilmagan fanalar',
            value: result.value.missing_in_new_university.length,
            tone: 'border-amber-200 bg-amber-50 text-amber-800',
        },
        {
            label: 'Kuafda oqtilgan,lekin talaba oqimagan fanlar',
            value: result.value.extra_in_new_university.length,
            tone: 'border-slate-200 bg-slate-50 text-slate-800',
        },
    ];
});

const hasResults = computed(() => result.value !== null);
const hasFilterCatalog = computed(() => filterCatalog.value.length > 0);
const canSubmit = computed(
    () =>
        !isLoadingFilters.value &&
        hasFilterCatalog.value &&
        selectedFile.value !== null &&
        selectedMajor.value !== '' &&
        selectedEducationForm.value !== '' &&
        selectedCourse.value !== '',
);

const majorOptions = computed(() => {
    let options = filterCatalog.value;

    if (selectedEducationForm.value) {
        options = options.filter(
            (option) => option.education_form === selectedEducationForm.value,
        );
    }

    if (selectedCourse.value) {
        options = options.filter(
            (option) => option.course === Number(selectedCourse.value),
        );
    }

    return [...new Set(options.map((option) => option.major))].sort();
});

const educationFormOptions = computed(() => {
    let options = filterCatalog.value;

    if (selectedMajor.value) {
        options = options.filter((option) => option.major === selectedMajor.value);
    }

    if (selectedCourse.value) {
        options = options.filter(
            (option) => option.course === Number(selectedCourse.value),
        );
    }

    return [...new Set(options.map((option) => option.education_form))].sort();
});

const courseOptions = computed(() => {
    let options = filterCatalog.value;

    if (selectedMajor.value) {
        options = options.filter((option) => option.major === selectedMajor.value);
    }

    if (selectedEducationForm.value) {
        options = options.filter(
            (option) => option.education_form === selectedEducationForm.value,
        );
    }

    return [...new Set(options.map((option) => option.course))].sort((a, b) => a - b);
});

function handleFileSelection(fileList: FileList | null): void {
    const file = fileList?.[0] ?? null;

    selectedFile.value = file;
    validationErrors.value = {};
    requestError.value = '';
}

function resetWorkspace(): void {
    selectedFile.value = null;
    selectedMajor.value = '';
    selectedEducationForm.value = '';
    selectedCourse.value = '';
    validationErrors.value = {};
    requestError.value = '';
    result.value = null;
}

async function loadFilterOptions(): Promise<void> {
    isLoadingFilters.value = true;
    filterRequestError.value = '';

    try {
        const response = await fetch(TransferController.filters.url(), {
            headers: {
                Accept: 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
        });

        const data = (await response.json()) as {
            catalog?: FilterCatalogEntry[];
            message?: string;
        };

        if (!response.ok) {
            filterCatalog.value = [];
            filterRequestError.value =
                data.message ??
                'Filter ma’lumotlarini yuklashda xatolik yuz berdi.';

            return;
        }

        filterCatalog.value = data.catalog ?? [];

        if (filterCatalog.value.length === 0) {
            filterRequestError.value =
                'Fanlar katalogi hozircha bo‘sh. Avval subjects jadvaliga ma’lumot yuklang.';
        }
    } catch (error) {
        filterCatalog.value = [];
        filterRequestError.value =
            'Filter ma’lumotlarini yuklab bo‘lmadi.';

        console.error(error);
    } finally {
        isLoadingFilters.value = false;
    }
}

async function submitTranscript(): Promise<void> {
    const errors: ValidationErrors = {};

    if (!selectedFile.value) {
        errors.pdf = ['Akademik ma’lumotnoma PDF faylini yuklang.'];
    }

    if (!selectedMajor.value) {
        errors.major = ['Yo‘nalishni tanlang.'];
    }

    if (!selectedEducationForm.value) {
        errors.education_form = ['Ta’lim shaklini tanlang.'];
    }

    if (!selectedCourse.value) {
        errors.course = ['Kursni tanlang.'];
    }

    if (Object.keys(errors).length > 0) {
        validationErrors.value = errors;

        return;
    }

    isSubmitting.value = true;
    validationErrors.value = {};
    requestError.value = '';

    const file = selectedFile.value;

    if (!file) {
        isSubmitting.value = false;

        return;
    }

    const payload = new FormData();
    payload.append('pdf', file);
    payload.append('major', selectedMajor.value);
    payload.append('education_form', selectedEducationForm.value);
    payload.append('course', selectedCourse.value);

    try {
        const csrfToken =
            document
                .querySelector('meta[name="csrf-token"]')
                ?.getAttribute('content') ?? '';

        const response = await fetch(TransferController.compare.url(), {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: payload,
            credentials: 'same-origin',
        });

        const data = (await response.json()) as
            | TranscriptComparisonResult
            | {
                  message?: string;
                  errors?: ValidationErrors;
              };

        if (!response.ok) {
            const errorData = data as {
                message?: string;
                errors?: ValidationErrors;
            };

            validationErrors.value = errorData.errors ?? {};
            requestError.value =
                errorData.message ??
                'Transcriptni tahlil qilishda xatolik yuz berdi.';
            result.value = null;

            return;
        }

        result.value = data as TranscriptComparisonResult;
        toast.success('Transcript tahlil qilindi.');
    } catch (error) {
        requestError.value = 'Server bilan bog‘lanishda xatolik yuz berdi.';
        result.value = null;

        console.error(error);
    } finally {
        isSubmitting.value = false;
    }
}

watch(selectedMajor, () => {
    delete validationErrors.value.major;
});

watch(selectedEducationForm, () => {
    delete validationErrors.value.education_form;
});

watch(selectedCourse, () => {
    delete validationErrors.value.course;
});

watch(majorOptions, (options) => {
    if (!selectedMajor.value && options.length === 1) {
        selectedMajor.value = options[0];
    }

    if (selectedMajor.value && !options.includes(selectedMajor.value)) {
        selectedMajor.value = '';
    }
});

watch(educationFormOptions, (options) => {
    if (!selectedEducationForm.value && options.length === 1) {
        selectedEducationForm.value = options[0];
    }

    if (
        selectedEducationForm.value &&
        !options.includes(selectedEducationForm.value)
    ) {
        selectedEducationForm.value = '';
    }
});

watch(courseOptions, (options) => {
    if (!selectedCourse.value && options.length === 1) {
        selectedCourse.value = String(options[0]);
    }

    if (selectedCourse.value && !options.includes(Number(selectedCourse.value))) {
        selectedCourse.value = '';
    }
});

watch(result, async (value, previousValue) => {
    if (!value || value === previousValue) {
        return;
    }

    await nextTick();

    resultsSection.value?.scrollIntoView({
        behavior: 'smooth',
        block: 'start',
    });
});

onMounted(() => {
    void loadFilterOptions();
});

function prettifySubject(value: string): string {
    return value
        .split(' ')
        .filter(Boolean)
        .map((chunk) => chunk.charAt(0).toUpperCase() + chunk.slice(1))
        .join(' ');
}

function prettifyOptionLabel(value: string): string {
    return value
        .split(' ')
        .filter(Boolean)
        .map((chunk) => chunk.charAt(0).toUpperCase() + chunk.slice(1))
        .join(' ');
}

function openSubjectsModal(title: string, subjects: string[]): void {
    modalTitle.value = title;
    modalSubjects.value = subjects;
    isModalOpen.value = true;
}

</script>

<template>
    <div class="space-y-5">
        <div class="mx-auto max-w-[72rem]">
            <Card class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <CardHeader class="space-y-1.5 pb-3">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <CardTitle class="text-base text-slate-900 sm:text-lg">Transcript yuklash</CardTitle>
                            <CardDescription>
                                Akademik ma’lumotnoma PDF faylini yuklang.
                            </CardDescription>
                        </div>
                        <div class="rounded-md border border-slate-200 bg-slate-50 p-2.5 text-slate-600">
                            <UploadCloud class="size-5" />
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-4">
                    <button
                        type="button"
                        class="group flex w-full flex-col items-center justify-center gap-2.5 rounded-lg border border-dashed px-4 py-5 text-center transition duration-200 sm:px-5 sm:py-6"
                        :class="
                            dragActive
                                ? 'border-slate-400 bg-slate-100'
                                : 'border-slate-300 bg-slate-50 hover:border-slate-400 hover:bg-slate-100'
                        "
                        @click="fileInput?.click()"
                        @dragenter.prevent="dragActive = true"
                        @dragover.prevent="dragActive = true"
                        @dragleave.prevent="dragActive = false"
                        @drop.prevent="
                            dragActive = false;
                            handleFileSelection($event.dataTransfer?.files ?? null);
                        "
                    >
                        <div class="flex size-11 items-center justify-center rounded-md border border-slate-200 bg-white text-slate-500 transition group-hover:text-slate-900">
                            <FileText class="size-5" />
                        </div>

                        <div class="space-y-1">
                            <p class="text-sm font-medium tracking-tight text-slate-900 sm:text-base">
                                PDF ma’lumotnomani shu yerga tashlang
                            </p>
                            <p class="text-sm leading-4 text-slate-500">
                                yoki fayl tanlash uchun bosing
                            </p>
                        </div>

                        <div class="rounded-md bg-slate-900 px-3 py-1.5 text-[11px] font-medium text-white">
                            Faqat PDF, 10 MB gacha
                        </div>
                    </button>

                    <input
                        ref="fileInput"
                        type="file"
                        accept="application/pdf"
                        class="hidden"
                        @change="
                            handleFileSelection(
                                ($event.target as HTMLInputElement).files,
                            )
                        "
                    >

                    <Alert v-if="requestError" variant="destructive">
                        <AlertCircle class="size-4" />
                        <AlertTitle>So‘rov bajarilmadi</AlertTitle>
                        <AlertDescription class="space-y-2">
                            <p>{{ requestError }}</p>
                            <ul
                                v-if="validationSummary.length > 1"
                                class="list-disc pl-5 text-sm"
                            >
                                <li
                                    v-for="message in validationSummary"
                                    :key="message"
                                >
                                    {{ message }}
                                </li>
                            </ul>
                        </AlertDescription>
                    </Alert>

                    <Alert v-if="filterRequestError" variant="destructive">
                        <AlertCircle class="size-4" />
                        <AlertTitle>Filterlar yuklanmadi</AlertTitle>
                        <AlertDescription class="space-y-3">
                            <p>{{ filterRequestError }}</p>
                            <Button
                                variant="outline"
                                class="rounded-md border-slate-300 bg-white"
                                :disabled="isLoadingFilters"
                                @click="loadFilterOptions"
                            >
                                <LoaderCircle
                                    v-if="isLoadingFilters"
                                    class="mr-2 size-4 animate-spin"
                                />
                                Qayta yuklash
                            </Button>
                        </AlertDescription>
                    </Alert>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                            <div class="min-w-0">
                                <p class="text-sm font-medium text-slate-900">Tanlangan hujjat</p>
                                <p class="mt-1 break-all text-sm leading-5 text-slate-500">
                                    {{
                                        selectedFile
                                            ? `${selectedFile.name} • ${(
                                                  selectedFile.size /
                                                  1024 /
                                                  1024
                                              ).toFixed(2)} MB`
                                            : 'Hali transcript tanlanmagan.'
                                    }}
                                </p>
                            </div>
                            <Badge
                                v-if="selectedFile"
                                class="border-emerald-200 bg-emerald-50 text-emerald-700"
                            >
                                Tayyor
                            </Badge>
                        </div>
                    </div>

                    <InputError :message="validationErrors.pdf?.[0]" />

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-3.5">
                        <div class="mb-2.5 flex items-center justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-900">
                                    Solishtirish filtrlari
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    Yo‘nalish, ta’lim shakli va kursni tanlang.
                                </p>
                            </div>
                            <Badge class="border-slate-200 bg-white text-slate-700">
                                3 ta filter
                            </Badge>
                        </div>

                        <div class="grid gap-2.5 lg:grid-cols-3">
                            <div class="grid gap-1.5">
                                <Label for="major-inline" class="text-xs font-medium text-slate-600">
                                    Yo‘nalish
                                </Label>
                                <div id="major-inline">
                                    <Select
                                        v-model="selectedMajor"
                                        :disabled="isLoadingFilters || majorOptions.length === 0"
                                    >
                                        <SelectTrigger class="h-9 w-full rounded-md border-slate-300 bg-white px-3 text-sm font-medium text-slate-800 shadow-sm transition hover:border-slate-400 hover:bg-white focus:border-slate-500">
                                            <SelectValue placeholder="Yo‘nalishni tanlang" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="major in majorOptions"
                                                :key="major"
                                                :value="major"
                                            >
                                                {{ prettifyOptionLabel(major) }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <InputError :message="validationErrors.major?.[0]" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="education-inline" class="text-xs font-medium text-slate-600">
                                    Ta’lim shakli
                                </Label>
                                <div id="education-inline">
                                    <Select
                                        v-model="selectedEducationForm"
                                        :disabled="isLoadingFilters || educationFormOptions.length === 0"
                                    >
                                        <SelectTrigger class="h-9 w-full rounded-md border-slate-300 bg-white px-3 text-sm font-medium text-slate-800 shadow-sm transition hover:border-slate-400 hover:bg-white focus:border-slate-500">
                                            <SelectValue placeholder="Ta’lim shaklini tanlang" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="educationForm in educationFormOptions"
                                                :key="educationForm"
                                                :value="educationForm"
                                            >
                                                {{ prettifyOptionLabel(educationForm) }}
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <InputError :message="validationErrors.education_form?.[0]" />
                            </div>

                            <div class="grid gap-1.5">
                                <Label for="course-inline" class="text-xs font-medium text-slate-600">
                                    Kurs
                                </Label>
                                <div id="course-inline">
                                    <Select
                                        v-model="selectedCourse"
                                        :disabled="isLoadingFilters || courseOptions.length === 0"
                                    >
                                        <SelectTrigger class="h-9 w-full rounded-md border-slate-300 bg-white px-3 text-sm font-medium text-slate-800 shadow-sm transition hover:border-slate-400 hover:bg-white focus:border-slate-500">
                                            <SelectValue placeholder="Kursni tanlang" />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem
                                                v-for="course in courseOptions"
                                                :key="course"
                                                :value="String(course)"
                                            >
                                                {{ course }}-kurs
                                            </SelectItem>
                                        </SelectContent>
                                    </Select>
                                </div>
                                <InputError :message="validationErrors.course?.[0]" />
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2.5 sm:flex-row sm:flex-wrap sm:items-start">
                        <Button
                            :disabled="isSubmitting || !canSubmit"
                            class="w-full min-w-44 rounded-md border-0 bg-slate-900 text-white shadow-sm hover:bg-slate-800 sm:w-auto"
                            @click="submitTranscript"
                        >
                            <LoaderCircle
                                v-if="isSubmitting"
                                class="mr-2 size-4 animate-spin"
                            />
                            <Search v-else class="mr-2 size-4" />
                            {{
                                isSubmitting
                                    ? 'Tahlil qilinmoqda...'
                                    : 'Fanlarni solishtirish'
                            }}
                        </Button>

                        <Button
                            variant="outline"
                            :disabled="isSubmitting && !hasResults"
                            class="w-full rounded-md border-slate-300 bg-white sm:w-auto"
                            @click="resetWorkspace"
                        >
                            Tozalash
                        </Button>
                    </div>

                    
                </CardContent>
            </Card>
        </div>

        <section
            v-if="result"
            ref="resultsSection"
            class="mx-auto grid max-w-6xl gap-6"
        >
            <Card class="rounded-lg border border-slate-200 bg-white shadow-sm">
                <CardHeader class="space-y-3">
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0">
                            <CardTitle class="text-lg text-slate-900 sm:text-xl">Natijalar</CardTitle>
                            <CardDescription>
                                Talaba ma’lumoti, umumiy ko‘rsatkichlar va qisqa xulosa.
                            </CardDescription>
                        </div>
                        <div class="rounded-md border border-slate-200 bg-slate-50 p-2.5 text-slate-600">
                            <Sparkles class="size-5" />
                        </div>
                    </div>
                </CardHeader>

                <CardContent class="space-y-5">
                    <div class="grid gap-3 xl:grid-cols-3">
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">
                                Talaba
                            </p>
                            <p class="mt-2 break-words text-sm font-semibold text-slate-900 sm:text-base">
                                {{ result.student.name || 'Noma’lum' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">
                                Fakultet
                            </p>
                            <p class="mt-2 break-words text-sm font-semibold text-slate-900 sm:text-base">
                                {{ result.student.faculty || 'Noma’lum' }}
                            </p>
                        </div>
                        <div class="rounded-lg border border-slate-200 bg-white p-4">
                            <p class="text-xs uppercase tracking-[0.18em] text-slate-500">
                                Yo‘nalish
                            </p>
                            <p class="mt-2 break-words text-sm font-semibold text-slate-900 sm:text-base">
                                {{ result.student.major || 'Noma’lum' }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <Badge class="border-slate-200 bg-slate-50 text-slate-700">
                            {{ selectedMajor || 'Tanlanmagan' }}
                        </Badge>
                        <Badge class="border-slate-200 bg-slate-50 text-slate-700">
                            {{ selectedEducationForm || 'Tanlanmagan' }}
                        </Badge>
                        <Badge class="border-slate-200 bg-slate-50 text-slate-700">
                            {{ selectedCourse ? `${selectedCourse}-kurs` : 'Tanlanmagan' }}
                        </Badge>
                    </div>

                    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        <div
                            v-for="card in summaryCards"
                            :key="card.label"
                            class="rounded-lg border p-4 shadow-sm"
                            :class="card.tone"
                        >
                            <p class="text-[11px] leading-4 font-medium tracking-[0.12em] opacity-80 sm:text-xs sm:leading-5 sm:tracking-[0.18em] break-words">
                                {{ card.label }}
                            </p>
                            <p class="mt-3 text-2xl font-semibold sm:text-3xl">
                                {{ card.value }}
                            </p>
                        </div>
                    </div>

                    <div
                        v-if="result.semester_breakdown?.length"
                        class="rounded-lg border border-slate-200 bg-white p-4"
                    >
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm font-semibold text-slate-900 sm:text-base">
                                Semestr bo‘yicha moslik
                            </p>
                            <Badge class="border-slate-200 bg-slate-50 text-slate-700">
                                {{ result.semester_breakdown.length }} ta semestr
                            </Badge>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-slate-200">
                            <table class="min-w-full text-left text-sm">
                                <thead class="bg-slate-50 text-slate-600">
                                    <tr>
                                        <th class="px-4 py-3 font-medium">Semestr</th>
                                        <th class="px-4 py-3 font-medium">Kurs</th>
                                        <th class="px-4 py-3 font-medium">Ajratilgan fanlar</th>
                                        <th class="px-4 py-3 font-medium">Mos kelganlar</th>
                                        <th class="px-4 py-3 font-medium">Mos kelmaganlar</th>
                                        <th class="px-4 py-3 font-medium">KUAFdagi ortiqcha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="semester in result.semester_breakdown"
                                        :key="semester.semester"
                                        class="border-t border-slate-200"
                                    >
                                        <td class="px-4 py-3 font-medium text-slate-800">
                                            {{ semester.semester }}-semestr
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            {{ semester.course }}-kurs
                                        </td>
                                        <td class="px-4 py-3 text-slate-700">
                                            <button
                                                type="button"
                                                class="font-semibold transition hover:underline focus:outline-none"
                                                @click="openSubjectsModal(`${semester.semester}-semestr: Ajratilgan fanlar`, semester.extracted_subjects)"
                                            >
                                                {{ semester.extracted_count }}
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 text-emerald-700">
                                            <button
                                                type="button"
                                                class="font-semibold transition hover:underline focus:outline-none"
                                                @click="openSubjectsModal(`${semester.semester}-semestr: Mos kelgan fanlar`, semester.matched_subjects)"
                                            >
                                                {{ semester.matched_count }}
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 text-rose-700">
                                            <button
                                                type="button"
                                                class="font-semibold transition hover:underline focus:outline-none"
                                                @click="openSubjectsModal(`${semester.semester}-semestr: Mos kelmagan (yetishmayotgan) fanlar`, semester.missing_subjects)"
                                            >
                                                {{ semester.missing_count }}
                                            </button>
                                        </td>
                                        <td class="px-4 py-3 text-amber-700">
                                            <button
                                                type="button"
                                                class="font-semibold transition hover:underline focus:outline-none"
                                                @click="openSubjectsModal(`${semester.semester}-semestr: KUAFdagi ortiqcha fanlar`, semester.extra_subjects)"
                                            >
                                                {{ semester.extra_count }}
                                            </button>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </CardContent>
            </Card>

            <div class="grid gap-6 xl:grid-cols-4">
                <Card class="rounded-lg border border-slate-200 bg-white shadow-sm xl:col-span-1">
                <CardHeader>
                    <CardTitle class="flex items-center gap-2 text-base text-slate-900 sm:text-lg">
                        <CheckCircle2 class="size-5 text-slate-600" />
                        Ajratilgan fanlar
                    </CardTitle>
                    <CardDescription>PDF ichidan satrlar bo‘yicha ajratilgan fanlar ro‘yxati.</CardDescription>
                </CardHeader>
                <CardContent>
                    <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                        <table class="min-w-full text-left text-sm">
                            <thead class="bg-slate-50 text-slate-500">
                                <tr>
                                    <th class="w-16 px-4 py-3 font-medium">#</th>
                                    <th class="px-4 py-3 font-medium">Fan nomi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr
                                    v-for="(subject, index) in result.subjects_extracted"
                                    :key="`${subject}-${index}`"
                                    class="border-t border-slate-200"
                                >
                                    <td class="px-4 py-3 text-slate-500">
                                        {{ index + 1 }}
                                    </td>
                                    <td class="px-4 py-3 font-medium text-slate-900">
                                        {{ prettifySubject(subject) }}
                                    </td>
                                </tr>
                                <tr v-if="result.subjects_extracted.length === 0">
                                    <td colspan="2" class="px-4 py-4 text-slate-500">
                                        Ajratilgan fan yo‘q.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </CardContent>
            </Card>

            <Card class="rounded-lg border border-slate-200 bg-white shadow-sm xl:col-span-3">
                <CardHeader>
                    <CardTitle class="text-base text-slate-900 sm:text-lg">Solishtirish jadvallari</CardTitle>
                    <CardDescription>Mos kelgan, yetishmayotgan va ortiqcha fanlar alohida jadvallarda ko‘rinadi.</CardDescription>
                </CardHeader>
                <CardContent class="grid gap-4 xl:grid-cols-3">
                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 p-4">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm font-medium leading-5 text-emerald-900 sm:text-base">
                                Mos kelgan fanlar
                            </p>
                            <Badge class="border-emerald-200 bg-white text-emerald-700">
                                {{ result.matched_subjects.length }}
                            </Badge>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-emerald-200 bg-white">
                            <table class="min-w-full text-left text-sm text-slate-800">
                                <thead class="bg-emerald-50 text-emerald-800">
                                    <tr>
                                        <th class="w-16 px-4 py-3 font-medium">#</th>
                                        <th class="px-4 py-3 font-medium">Fan nomi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(subject, index) in result.matched_subjects"
                                        :key="`${subject}-${index}`"
                                        class="border-t border-emerald-100"
                                    >
                                        <td class="px-4 py-3 text-emerald-700">
                                            {{ index + 1 }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ prettifySubject(subject) }}
                                        </td>
                                    </tr>
                                    <tr v-if="result.matched_subjects.length === 0">
                                        <td colspan="2" class="px-4 py-4 text-slate-500">
                                            Mos kelgan fan topilmadi.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm font-medium leading-5 text-amber-900 sm:text-base break-words">
                                Talaba o'qigan lekin kuafda oqitilmagan fanalar
                            </p>
                            <Badge class="border-amber-200 bg-white text-amber-700">
                                {{ result.missing_in_new_university.length }}
                            </Badge>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-amber-200 bg-white">
                            <table class="min-w-full text-left text-sm text-slate-800">
                                <thead class="bg-amber-50 text-amber-800">
                                    <tr>
                                        <th class="w-16 px-4 py-3 font-medium">#</th>
                                        <th class="px-4 py-3 font-medium">Fan nomi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(subject, index) in result.missing_in_new_university"
                                        :key="`${subject}-${index}`"
                                        class="border-t border-amber-100"
                                    >
                                        <td class="px-4 py-3 text-amber-700">
                                            {{ index + 1 }}
                                        </td>
                                        <td class="px-4 py-3">
                                            {{ prettifySubject(subject) }}
                                        </td>
                                    </tr>
                                    <tr v-if="result.missing_in_new_university.length === 0">
                                        <td colspan="2" class="px-4 py-4 text-slate-500">
                                            Yetishmayotgan fan yo‘q.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="rounded-lg border border-slate-200 bg-slate-50 p-4">
                        <div class="mb-3 flex items-center justify-between gap-3">
                            <p class="text-sm font-medium leading-5 text-slate-900 sm:text-base break-words">
                                Kuafda oqitilgan,lekin talaba oqimagan fanlar
                            </p>
                            <Badge class="border-slate-200 bg-white text-slate-700">
                                {{ result.extra_in_new_university.length }}
                            </Badge>
                        </div>
                        <div class="overflow-x-auto rounded-lg border border-slate-200 bg-white">
                            <table class="min-w-full text-left text-sm text-slate-800">
                                <thead class="bg-slate-100 text-slate-700">
                                    <tr>
                                        <th class="w-16 px-4 py-3 font-medium">#</th>
                                        <th class="px-4 py-3 font-medium">Fan nomi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr
                                        v-for="(subject, index) in result.extra_in_new_university"
                                        :key="`${subject.name}-${index}`"
                                        class="border-t border-slate-200"
                                    >
                                        <td class="px-4 py-3 text-slate-500">
                                            {{ index + 1 }}
                                        </td>
                                        <td class="px-4 py-3 flex items-center justify-between gap-2">
                                            <span>{{ prettifySubject(subject.name) }}</span>
                                            <Badge v-if="subject.is_repeated" class="bg-amber-100 text-amber-800 border-amber-200 hover:bg-amber-100">
                                                Takrorlangan
                                            </Badge>
                                        </td>
                                    </tr>
                                    <tr v-if="result.extra_in_new_university.length === 0">
                                        <td colspan="2" class="px-4 py-4 text-slate-500">
                                            Ortiqcha fan yo‘q.
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </CardContent>
            </Card>
            </div>
        </section>

        <section v-if="result?.debug_excerpt && result?.subjects_extracted.length === 0" class="grid gap-6">
            <Card class="border-white/50 bg-white/80 shadow-xl shadow-slate-100/60 backdrop-blur">
                <CardHeader>
                    <CardTitle class="text-lg text-slate-900">Parser o‘qigan matn</CardTitle>
                    <CardDescription>
                        Agar fanlar chiqmasa, parser PDF ichidan aynan mana shu matnni olayotgan bo‘ladi.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <pre class="overflow-x-auto rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 whitespace-pre-wrap text-slate-700">{{ result.debug_excerpt }}</pre>
                </CardContent>
            </Card>
        </section>

        <section v-if="result?.debug_extraction && result?.subjects_extracted.length === 0" class="grid gap-6 xl:grid-cols-2">
            <Card class="border-white/50 bg-white/80 shadow-xl shadow-slate-100/60 backdrop-blur">
                <CardHeader>
                    <CardTitle class="text-lg text-slate-900">Tayyorlangan satrlar</CardTitle>
                    <CardDescription>
                        Ajratish qoidalari ishlashidan oldingi satrlar.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <pre class="overflow-x-auto rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 whitespace-pre-wrap text-slate-700">{{ result.debug_extraction.prepared_lines.join('\n') }}</pre>
                </CardContent>
            </Card>

            <Card class="border-white/50 bg-white/80 shadow-xl shadow-slate-100/60 backdrop-blur">
                <CardHeader>
                    <CardTitle class="text-lg text-slate-900">Debug subjectlar</CardTitle>
                    <CardDescription>
                        Servis ichida topilgan normalizatsiya qilingan fanlar.
                    </CardDescription>
                </CardHeader>
                <CardContent>
                    <pre class="overflow-x-auto rounded-2xl border border-slate-200 bg-slate-50 p-4 text-xs leading-6 whitespace-pre-wrap text-slate-700">{{ result.debug_extraction.extracted_subjects.join('\n') }}</pre>
                </CardContent>
            </Card>
        </section>

        <Dialog :open="isModalOpen" @update:open="isModalOpen = $event">
            <DialogContent class="sm:max-w-lg rounded-xl border border-slate-200 bg-white p-6 shadow-xl">
                <DialogHeader class="space-y-1.5 border-b border-slate-100 pb-3">
                    <DialogTitle class="text-lg font-semibold text-slate-900">
                        {{ modalTitle }}
                    </DialogTitle>
                    <DialogDescription class="text-xs text-slate-500">
                        Mazkur bo‘limdagi barcha fanlar ro‘yxati.
                    </DialogDescription>
                </DialogHeader>

                <div class="mt-4 max-h-[350px] overflow-y-auto pr-1">
                    <ul v-if="modalSubjects.length > 0" class="divide-y divide-slate-100">
                        <li
                            v-for="(subject, idx) in modalSubjects"
                            :key="subject + idx"
                            class="flex items-center justify-between py-2.5 text-sm animate-fade-in"
                        >
                            <span class="font-medium text-slate-700">
                                {{ idx + 1 }}. {{ prettifySubject(subject) }}
                            </span>
                        </li>
                    </ul>
                    <div v-else class="flex flex-col items-center justify-center py-8 text-center">
                        <p class="text-sm text-slate-500 font-medium">Ushbu bo‘limda fanlar mavjud emas.</p>
                    </div>
                </div>
            </DialogContent>
        </Dialog>
    </div>
</template>
