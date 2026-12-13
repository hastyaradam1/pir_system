<script setup>
import Layout from '@/layouts/AppLayout.vue';
import { Link, useForm, usePage } from '@inertiajs/vue3';
import { route } from 'ziggy-js';
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue';
import { toast } from 'vue3-toastify';
import 'vue3-toastify/dist/index.css';

const props = defineProps({
  subject: Object,
  paper: Object,
  isEdit: Boolean,
  logoUrl: String,
});

const page = usePage();
watch(
  () => page.props.flash,
  (flash) => {
    if (flash?.success) toast.success(flash.success);
    if (flash?.errors) toast.error(flash.errors);
    if (flash?.warning) toast.warning(flash.warning);
  },
  { deep: true, immediate: true }
);

const form = useForm({
  grade_id: props.paper.grade_id ?? null,
  exam_type: props.paper.exam_type ?? 'theory',
  language: props.paper.language ?? 'en',
  institute_name: props.paper.institute_name ?? 'Private Institute of Ranya',
  title: props.paper.title ?? 'First Course Exam',
  stage_label: props.paper.stage_label ?? '',
  subject_label: props.paper.subject_label ?? props.subject.name,
  exam_time: props.paper.exam_time ?? '1 Hour',
  exam_date: props.paper.exam_date ?? '',
  academic_year: props.paper.academic_year ?? '2026 – 2027',
  total_marks: props.paper.total_marks ?? 60,
  show_student_info: props.paper.show_student_info ?? true,
  note: props.paper.note ?? '',
  questions: Array.isArray(props.paper.questions)
    ? JSON.parse(JSON.stringify(props.paper.questions))
    : [],
  good_luck_text: props.paper.good_luck_text ?? '::Good Luck::',
  examiner_label: props.paper.examiner_label ?? 'Examiner',
  examiner_name: props.paper.examiner_name ?? '',
  member_label: props.paper.member_label ?? 'Member',
  member_name: props.paper.member_name ?? '',
  font_size: props.paper.font_size ?? 14,
  status: props.paper.status ?? 'draft',
});

const showPreview = ref(true);
const activeSection = ref('questions'); // header | questions | footer
const uploadingIndex = ref(null);
const collapsedQuestions = ref({});

function toggleQuestionCollapse(q, qIdx) {
  const key = q.id ?? qIdx;
  collapsedQuestions.value[key] = !collapsedQuestions.value[key];
}

function isQuestionCollapsed(q, qIdx) {
  const key = q.id ?? qIdx;
  return Boolean(collapsedQuestions.value[key]);
}

function setAllQuestionsCollapsed(collapsed) {
  const next = {};
  form.questions.forEach((q, idx) => {
    const key = q.id ?? idx;
    next[key] = collapsed;
  });
  collapsedQuestions.value = next;
}

const isRtl = computed(() => form.language === 'ku' || form.language === 'ar');

const computedQuestionsTotal = computed(() => {
  return form.questions.reduce((sum, q) => sum + (parseFloat(q.marks) || 0), 0);
});

const marksMismatch = computed(() => {
  return Math.abs(computedQuestionsTotal.value - (parseFloat(form.total_marks) || 0)) > 0.01;
});

function syncTotalMarks() {
  form.total_marks = computedQuestionsTotal.value;
}

function applyLanguageDefaults(lang) {
  form.language = lang;
  if (lang === 'ku') {
    if (form.institute_name === 'Private Institute of Ranya' || form.institute_name === 'معهد رانية الأهلي') {
      form.institute_name = 'پەیمانگەی ڕانیەی ناحکومی';
    }
    if (form.title === 'First Course Exam' || form.title === 'امتحان الكورس الأول') {
      form.title = 'تاقیکردنەوەی وەرزی یەکەم';
    }
    if (form.exam_time === '1 Hour' || form.exam_time === 'ساعة واحدة') {
      form.exam_time = '١ کاتژمێر';
    }
    if (form.good_luck_text === '::Good Luck::' || form.good_luck_text === '::بالتوفيق::') {
      form.good_luck_text = '::بەهیوای سەرکەوتن::';
    }
    if (form.examiner_label === 'Examiner' || form.examiner_label === 'الممتحن') {
      form.examiner_label = 'مامۆستای وانە';
    }
    if (form.member_label === 'Member' || form.member_label === 'عضو اللجنة') {
      form.member_label = 'ئەندامی لیژنە';
    }
  } else if (lang === 'ar') {
    if (form.institute_name === 'Private Institute of Ranya' || form.institute_name === 'پەیمانگەی ڕانیەی ناحکومی') {
      form.institute_name = 'معهد رانية الأهلي';
    }
    if (form.title === 'First Course Exam' || form.title === 'تاقیکردنەوەی وەرزی یەکەم') {
      form.title = 'امتحان الكورس الأول';
    }
    if (form.exam_time === '1 Hour' || form.exam_time === '١ کاتژمێر') {
      form.exam_time = 'ساعة واحدة';
    }
    if (form.good_luck_text === '::Good Luck::' || form.good_luck_text === '::بەهیوای سەرکەوتن::') {
      form.good_luck_text = '::بالتوفيق::';
    }
    if (form.examiner_label === 'Examiner' || form.examiner_label === 'مامۆستای وانە') {
      form.examiner_label = 'الممتحن';
    }
    if (form.member_label === 'Member' || form.member_label === 'ئەندامی لیژنە') {
      form.member_label = 'عضو اللجنة';
    }
  } else {
    if (form.institute_name === 'پەیمانگەی ڕانیەی ناحکومی' || form.institute_name === 'معهد رانية الأهلي') {
      form.institute_name = 'Private Institute of Ranya';
    }
    if (form.title === 'تاقیکردنەوەی وەرزی یەکەم' || form.title === 'امتحان الكورس الأول') {
      form.title = 'First Course Exam';
    }
    if (form.exam_time === '١ کاتژمێر' || form.exam_time === 'ساعة واحدة') {
      form.exam_time = '1 Hour';
    }
    if (form.good_luck_text === '::بەهیوای سەرکەوتن::' || form.good_luck_text === '::بالتوفيق::') {
      form.good_luck_text = '::Good Luck::';
    }
    if (form.examiner_label === 'مامۆستای وانە' || form.examiner_label === 'الممتحن') {
      form.examiner_label = 'Examiner';
    }
    if (form.member_label === 'ئەندامی لیژنە' || form.member_label === 'عضو اللجنة') {
      form.member_label = 'Member';
    }
  }
}

const A4_WIDTH_PX = 794; // 210mm at 96dpi (matches exam_paper_print.blade.php)
const A4_MIN_HEIGHT_PX = 1123; // 297mm at 96dpi
const previewViewportRef = ref(null);
const previewSheetRef = ref(null);
const previewScale = ref(1);
const previewSheetHeight = ref(A4_MIN_HEIGHT_PX);
let previewResizeObserver = null;

function updatePreviewMetrics() {
  if (previewViewportRef.value) {
    const availW = previewViewportRef.value.clientWidth;
    if (availW > 0) {
      previewScale.value = Math.min(1, availW / A4_WIDTH_PX);
    }
  }
  if (previewSheetRef.value) {
    const h = previewSheetRef.value.scrollHeight;
    if (h > 0) {
      previewSheetHeight.value = Math.max(A4_MIN_HEIGHT_PX, h);
    }
  }
}

function attachPreviewObserver() {
  if (previewResizeObserver) {
    previewResizeObserver.disconnect();
    previewResizeObserver = null;
  }
  if (typeof ResizeObserver === 'undefined') {
    updatePreviewMetrics();
    return;
  }
  previewResizeObserver = new ResizeObserver(() => {
    updatePreviewMetrics();
  });
  if (previewViewportRef.value) previewResizeObserver.observe(previewViewportRef.value);
  if (previewSheetRef.value) previewResizeObserver.observe(previewSheetRef.value);
  updatePreviewMetrics();
}

onMounted(() => {
  nextTick(attachPreviewObserver);
});

onBeforeUnmount(() => {
  if (previewResizeObserver) {
    previewResizeObserver.disconnect();
    previewResizeObserver = null;
  }
});

watch(showPreview, (visible) => {
  if (visible) {
    nextTick(attachPreviewObserver);
  } else if (previewResizeObserver) {
    previewResizeObserver.disconnect();
    previewResizeObserver = null;
  }
});

watch(
  () => [form.questions, form.font_size, form.language, form.note, form.show_student_info],
  () => nextTick(updatePreviewMetrics),
  { deep: true }
);

const questionTypes = [
  { key: 'mcq', icon: '🔘', label: 'هەڵبژاردن (MCQ)' },
  { key: 'true_false', icon: '✅', label: 'ڕاست و هەڵە (T/F)' },
  { key: 'code_output', icon: '💻', label: 'ئەنجامی کۆد (Output)' },
  { key: 'sub_questions', icon: '🔤', label: 'پرسیاری لقەکان (A\\ B\\)' },
  { key: 'fill_blank', icon: '✏️', label: 'پڕکردنەوەی بۆشایی' },
  { key: 'matching', icon: '🔗', label: 'گەیاندن (Matching)' },
  { key: 'practical_task', icon: '🛠️', label: 'ئەرکی پڕاکتیکی' },
  { key: 'essay', icon: '📝', label: 'پرسیاری نووسین' },
];

function defaultTitleForType(type) {
  const l = form.language;
  const map = {
    mcq: { en: 'Choose the correct answer:', ku: 'وەڵامی ڕاست هەڵبژێرە:', ar: 'اختر الإجابة الصحيحة:' },
    true_false: { en: 'Determine (True/False) for the following statements:', ku: 'ڕاست و هەڵەی ئەم دەستەواژانە دیاری بکە:', ar: 'حدد (صح / خطأ) للعبارات التالية:' },
    code_output: { en: 'What is the output of the following programs?', ku: 'ئەنجامی (Output) ئەم بەرنامانە چییە؟', ar: 'ما هو ناتج البرامج التالية؟' },
    sub_questions: { en: 'Answer the following questions:', ku: 'وەڵامی ئەم پرسیارانەی خوارەوە بدەوە:', ar: 'أجب عن الأسئلة التالية:' },
    fill_blank: { en: 'Fill in the blanks with the correct word:', ku: 'ئەم بۆشاییانەی خوارەوە بە وشەی گونجاو پڕبکەرەوە:', ar: 'املأ الفراغات التالية:' },
    matching: { en: 'Match Column A with Column B:', ku: 'ستوونی A بە ستوونی B بگەیەنە:', ar: 'صل بين العمود A والعمود B:' },
    practical_task: { en: 'Practical Task:', ku: 'ئەرکی پڕاکتیکی:', ar: 'المهمة العملية:' },
    essay: { en: 'Explain the following:', ku: 'ئەمەی خوارەوە ڕوون بکەرەوە:', ar: 'اشرح ما يلي:' },
  };
  return map[type]?.[l] ?? map[type]?.en ?? '';
}

function addQuestion(type) {
  const base = {
    id: Date.now() + Math.random(),
    type,
    title: defaultTitleForType(type),
    marks: 10,
    image_url: '',
  };

  if (type === 'mcq') {
    base.marks = 16;
    base.items = [
      { text: '', options: ['', '', '', ''] },
    ];
  } else if (type === 'true_false') {
    base.marks = 16;
    base.show_tf_box = false;
    base.items = [{ text: '' }, { text: '' }];
  } else if (type === 'code_output') {
    base.marks = 12;
    base.code_blocks = [
      { code: '', output_label: 'Output:' },
      { code: '', output_label: 'Output:' },
    ];
  } else if (type === 'sub_questions') {
    base.marks = 16;
    base.sub_questions = [
      { label: isRtl.value ? 'أ' : 'A', text: '', marks: 8, answer_lines: 0, numbered_lines: false, extra_spacing: 0 },
      { label: isRtl.value ? 'ب' : 'B', text: '', marks: 8, answer_lines: 0, numbered_lines: false, extra_spacing: 0 },
    ];
  } else if (type === 'fill_blank') {
    base.marks = 10;
    base.word_bank = '';
    base.items = [{ text: '' }];
  } else if (type === 'matching') {
    base.marks = 10;
    base.pairs = [
      { left: '', right: '' },
      { left: '', right: '' },
    ];
  } else if (type === 'practical_task') {
    base.marks = 20;
    base.body = '';
    base.steps = [
      { text: '', marks: 10 },
      { text: '', marks: 10 },
    ];
  } else {
    base.marks = 10;
    base.body = '';
    base.answer_lines = 3;
  }

  base.image_scale = 75;
  base.image_position = 'below';

  form.questions.push(base);
  activeSection.value = 'questions';
}

function removeQuestion(index) {
  form.questions.splice(index, 1);
}

function duplicateQuestion(index) {
  const clone = JSON.parse(JSON.stringify(form.questions[index]));
  clone.id = Date.now() + Math.random();
  form.questions.splice(index + 1, 0, clone);
}

function moveQuestion(index, delta) {
  const target = index + delta;
  if (target < 0 || target >= form.questions.length) return;
  const item = form.questions.splice(index, 1)[0];
  form.questions.splice(target, 0, item);
}

function syncSubQuestionMarks(q) {
  if (q.type === 'sub_questions' && Array.isArray(q.sub_questions)) {
    q.marks = q.sub_questions.reduce((s, sq) => s + (parseFloat(sq.marks) || 0), 0);
  } else if (q.type === 'practical_task' && Array.isArray(q.steps)) {
    const sum = q.steps.reduce((s, st) => s + (parseFloat(st.marks) || 0), 0);
    if (sum > 0) q.marks = sum;
  }
}

async function handleImageUpload(event, qIndex) {
  const file = event.target.files?.[0];
  if (!file) return;

  uploadingIndex.value = qIndex;
  try {
    const fd = new FormData();
    fd.append('image', file);
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const uploadUrl = route('teacher.subject.exam-papers.upload-image', { subject: props.subject.id });
    const res = await fetch(uploadUrl, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': csrf,
        'X-Requested-With': 'XMLHttpRequest',
        Accept: 'application/json',
      },
      body: fd,
    });
    const rawText = await res.text();
    let data = {};
    try {
      data = rawText ? JSON.parse(rawText) : {};
    } catch {
      throw new Error('Invalid server response');
    }
    if (!res.ok || !data.url) {
      throw new Error(data.message || 'Upload failed');
    }
    const q = form.questions[qIndex];
    q.image_url = data.url;
    if (!q.image_scale) q.image_scale = 75;
    if (!q.image_position) q.image_position = 'below';
    toast.success('وێنەکە بە سەرکەوتوویی بارکرا.');
  } catch (err) {
    toast.error(err?.message || 'هەڵەیەک لە بارکردنی وێنەکە ڕوویدا.');
  } finally {
    uploadingIndex.value = null;
    event.target.value = '';
  }
}

function loadSampleTemplate() {
  if (form.questions.length > 0 && !confirm('ئایا دڵنیایت دەتەوێت نموونەی پرسیارەکان باربکەیت؟ پرسیارە ئێستاکانت دەگۆڕدرێن.')) {
    return;
  }
  if (form.exam_type === 'practical') {
    form.total_marks = 40;
    form.questions = [
      {
        id: Date.now() + 1,
        type: 'practical_task',
        title: form.language === 'ku' ? 'ئەرکی پڕاکتیکی یەکەم:' : 'Practical Task 1: Build a Class & Main Program:',
        marks: 25,
        image_url: '',
        body: form.language === 'ku'
          ? 'بەرنامەیەک بنووسە کە کڵاسێک دروست بکات و ئەمانەی خوارەوە جێبەجێ بکات:'
          : 'Create a program with a class named Student that implements the following requirements:',
        steps: [
          { text: form.language === 'ku' ? 'دروستکردنی فیلدەکان و Constructor' : 'Define fields (id, name, grade) and a parameterized constructor', marks: 10 },
          { text: form.language === 'ku' ? 'دروستکردنی فەنکشنی پیشاندانی زانیاری' : 'Write a display() method to print student details', marks: 8 },
          { text: form.language === 'ku' ? 'دروستکردنی دوو Object لە ناو main()' : 'Create two objects in main() and invoke display()', marks: 7 },
        ],
      },
      {
        id: Date.now() + 2,
        type: 'essay',
        title: form.language === 'ku' ? 'پرسیاری تاوتوێکردن و ڕاستکردنەوەی هەڵە:' : 'Debugging & Code Modification:',
        marks: 15,
        image_url: '',
        body: form.language === 'ku'
          ? 'ئەو کۆدەی لەسەر کۆمپیوتەرەکەت هەیە هەڵەکانی بدۆزەرەوە و چاکی بکە.'
          : 'Find and fix the syntax/runtime errors in the provided project file and demonstrate the working output.',
        answer_lines: 0,
      },
    ];
  } else {
    form.total_marks = 60;
    form.questions = [
      {
        id: Date.now() + 1,
        type: 'mcq',
        title: 'Choose the correct answer:',
        marks: 16,
        image_url: '',
        items: [
          {
            text: 'Which one in Java should begin with an uppercase letter.',
            options: ['Method Name', 'Class Name', 'Object Name', 'Variable Name'],
          },
          {
            text: 'Which keyword in Java is used to allocate memory at runtime?',
            options: ['new', 'this', 'void', 'static'],
          },
        ],
      },
      {
        id: Date.now() + 2,
        type: 'true_false',
        title: 'Determine (True/False) for the following statements:',
        marks: 16,
        image_url: '',
        show_tf_box: false,
        items: [
          { text: 'Constructor is invoked at the time of object creation.' },
          { text: 'An object has three characteristics: state, behavior and identity.' },
          { text: 'Constructors can be final.' },
        ],
      },
      {
        id: Date.now() + 3,
        type: 'code_output',
        title: 'What is the output of the following programs?',
        marks: 12,
        image_url: '',
        code_blocks: [
          {
            code: 'class Car {\n  void display() { System.out.println("BYD"); }\n  Car() { System.out.println("Driving the Car"); }\n  public static void main(String[] args) {\n    Car c = new Car();\n    c.display();\n  }\n}',
            output_label: 'Output:',
          },
          {
            code: 'public class Calculator {\n  void sub(int a, int b) { System.out.println(a - b); }\n  public static void main(String[] args) {\n    Calculator s1 = new Calculator();\n    s1.sub(14, 7);\n  }\n}',
            output_label: 'Output:',
          },
        ],
      },
      {
        id: Date.now() + 4,
        type: 'sub_questions',
        title: 'Answer the following questions:',
        marks: 16,
        image_url: '',
        sub_questions: [
          { label: 'A', text: 'Write the syntax to declare a Java object for class name (Student).', marks: 7, answer_lines: 1, numbered_lines: false },
          { label: 'B', text: 'There are three (3) types of constructors:', marks: 9, answer_lines: 3, numbered_lines: true },
        ],
      },
    ];
  }
}

function submitForm() {
  if (props.isEdit && props.paper.id) {
    form.put(
      route('teacher.subject.exam-papers.update', {
        subject: props.subject.id,
        examPaper: props.paper.id,
      }),
      { preserveScroll: true }
    );
  } else {
    form.post(
      route('teacher.subject.exam-papers.store', {
        subject: props.subject.id,
      }),
      { preserveScroll: true }
    );
  }
}

// Preview Helpers
const previewLabels = computed(() => {
  if (form.language === 'ku') {
    return {
      name: 'ناو:',
      group: 'گرووپ:',
      stage: 'قۆناغ:',
      subject: 'بابەت:',
      time: 'کات:',
      date: 'بەروار:',
      year: 'ساڵی خوێندن:',
      note: 'تێبینی:',
      qPrefix: 'پ',
      colA: 'ستوونی A',
      colB: 'ستوونی B',
      typeLabel: form.exam_type === 'practical' ? 'پڕاکتیکی' : 'تیۆری',
      letters: ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح'],
    };
  }
  if (form.language === 'ar') {
    return {
      name: 'الاسم:',
      group: 'المجموعة:',
      stage: 'المرحلة:',
      subject: 'المادة:',
      time: 'الوقت:',
      date: 'التاريخ:',
      year: 'السنة الدراسية:',
      note: 'ملاحظة:',
      qPrefix: 'س',
      colA: 'العمود A',
      colB: 'العمود B',
      typeLabel: form.exam_type === 'practical' ? 'عملي' : 'نظري',
      letters: ['أ', 'ب', 'ج', 'د', 'هـ', 'و', 'ز', 'ح'],
    };
  }
  return {
    name: 'Name:',
    group: 'Group:',
    stage: 'Stage:',
    subject: 'Subject:',
    time: 'Time:',
    date: 'Date:',
    year: 'Year',
    note: 'Note:',
    qPrefix: 'Q',
    colA: 'Column A',
    colB: 'Column B',
    typeLabel: form.exam_type === 'practical' ? 'Practical' : 'Theory',
    letters: ['A', 'B', 'C', 'D', 'E', 'F', 'G', 'H'],
  };
});

const previewTitleWithType = computed(() => {
  const t = (form.title || '').trim();
  const tl = previewLabels.value.typeLabel;
  if (!tl || t.toLowerCase().includes(tl.toLowerCase())) return t;
  return `${t} (${tl})`;
});

const formattedPreviewDate = computed(() => {
  if (!form.exam_date) return '___ / ___ / _____';
  const parts = form.exam_date.split('-');
  const raw = parts.length === 3 ? `${parts[2]} / ${parts[1]} / ${parts[0]}` : form.exam_date;
  return localizeDigits(raw, form.language);
});

function localizeDigits(val, lang) {
  const str = String(val ?? '');
  if (lang !== 'ku' && lang !== 'ar') return str;
  const map = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
  return str.replace(/\d/g, (d) => map[Number(d)]);
}

function formatAcademicYear(val) {
  const raw = String(val ?? '2026 – 2027').trim().replace(/^[()\s]+|[()\s]+$/g, '');
  return raw.replace(/\s*([–\-])\s*/g, ' $1 ');
}

function fmtNum(val) {
  const n = parseFloat(val) || 0;
  const clean = Number.isInteger(n) ? String(n) : String(Number(n.toFixed(2)));
  return localizeDigits(clean, form.language);
}

function formatMarksLabel(m) {
  const n = parseFloat(m) || 0;
  if (form.language === 'ku') return `(${fmtNum(n)} نمرە)`;
  if (form.language === 'ar') return `(${fmtNum(n)} درجة)`;
  return `(${fmtNum(n)} ${n === 1 ? 'Mark' : 'Marks'})`;
}

function capitalizeEnglishWords(text, lang) {
  const str = String(text ?? '');
  if (lang !== 'en') return str;
  return str.replace(/\b([a-zA-Z])/g, (ch) => ch.toUpperCase());
}

function capitalizeHeaderFieldWords(text) {
  const str = String(text ?? '');
  return str.replace(/\b([a-zA-Z])/g, (ch) => ch.toUpperCase());
}

function parseWordBank(wb, lang = form.language) {
  const list = Array.isArray(wb)
    ? wb.map((w) => String(w || '').trim()).filter(Boolean)
    : typeof wb === 'string'
    ? wb
        .split(/[,،]+/)
        .map((w) => w.trim())
        .filter(Boolean)
    : [];
  return list.map((w) => capitalizeEnglishWords(w, lang));
}

function clampUnderscores(text) {
  return String(text ?? '').replace(/_{11,}/g, '__________');
}

function onFillBlankInput(item, event) {
  const clamped = clampUnderscores(event.target.value);
  item.text = clamped;
  if (event.target.value !== clamped) {
    event.target.value = clamped;
  }
}

function questionTypeName(type) {
  return questionTypes.find((t) => t.key === type)?.label ?? type;
}
</script>

<template>
  <Layout>
    <div class="w-full px-3 sm:px-5 lg:px-6 py-5 text-base" dir="rtl">
      <!-- Sticky Top Action Bar -->
      <div class="sticky top-2 z-30 bg-white/95 backdrop-blur rounded-2xl shadow-sm border border-slate-200 p-4 mb-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
          <div class="flex items-center gap-3">
            <Link
              :href="route('teacher.subject.exam-papers.index', { subject: subject.id })"
              class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-100 text-slate-700 hover:bg-slate-200 transition font-bold text-lg"
              title="گەڕانەوە بۆ لیست"
            >
              →
            </Link>
            <div>
              <div class="flex items-center gap-2.5 flex-wrap">
                <h1 class="font-bold text-slate-800 text-lg md:text-xl">
                  {{ isEdit ? 'دەستکاریکردنی ئەسیلە' : 'دانانی ئەسیلەی نوێ' }} — {{ subject.name }}
                </h1>
                <span
                  :class="[
                    'text-sm font-bold px-3 py-0.5 rounded-full border',
                    form.exam_type === 'practical'
                      ? 'bg-emerald-50 text-emerald-700 border-emerald-200'
                      : 'bg-indigo-50 text-indigo-700 border-indigo-200',
                  ]"
                >
                  {{ form.exam_type === 'practical' ? '💻 پڕاکتیکی' : '📘 تیۆری' }}
                </span>
              </div>
            <div class="text-sm text-slate-600 mt-1 flex items-center gap-2 flex-wrap">
              <span>کۆی نمرەی پرسیارەکان: <strong :class="marksMismatch ? 'text-amber-600' : 'text-emerald-600'">{{ fmtNum(computedQuestionsTotal) }}</strong> / {{ fmtNum(form.total_marks) }}</span>
                <button
                  v-if="marksMismatch"
                  type="button"
                  @click="syncTotalMarks"
                  class="text-indigo-600 font-bold hover:underline cursor-pointer"
                >
                  (هاوتاکردنی کۆی نمرە)
                </button>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="showPreview = !showPreview"
              class="inline-flex items-center gap-1.5 bg-slate-100 text-slate-700 border border-slate-200 text-sm font-bold px-3.5 py-2.5 rounded-xl hover:bg-slate-200 transition cursor-pointer"
            >
              <span>{{ showPreview ? '🙈 شاردنەوەی پێشبینین' : '👁️ پیشاندانی پێشبینین' }}</span>
            </button>

            <button
              type="button"
              @click="loadSampleTemplate"
              class="inline-flex items-center gap-1.5 bg-amber-50 text-amber-800 border border-amber-200 text-sm font-bold px-3.5 py-2.5 rounded-xl hover:bg-amber-100 transition cursor-pointer"
              title="بارکردنی نموونەیەکی ئامادە"
            >
              ✨ نموونەی ئامادە
            </button>

            <a
              v-if="isEdit && paper.id"
              :href="route('teacher.subject.exam-papers.print', { subject: subject.id, examPaper: paper.id })"
              target="_blank"
              class="inline-flex items-center gap-1.5 bg-emerald-600 text-white text-sm font-bold px-4 py-2.5 rounded-xl hover:bg-emerald-700 transition"
            >
              🖨️ چاپکردن / PDF
            </a>

            <a
              v-if="isEdit && paper.id"
              :href="route('teacher.subject.exam-papers.word', { subject: subject.id, examPaper: paper.id })"
              class="inline-flex items-center gap-1.5 bg-blue-600 text-white text-sm font-bold px-4 py-2.5 rounded-xl hover:bg-blue-700 transition"
            >
              📘 داگرتنی Word
            </a>

            <button
              type="button"
              :disabled="form.processing"
              @click="submitForm"
              class="inline-flex items-center gap-1.5 bg-indigo-600 text-white text-sm font-bold px-5 py-2.5 rounded-xl hover:bg-indigo-700 shadow-sm shadow-indigo-600/20 transition disabled:opacity-50 cursor-pointer"
            >
              <span>💾</span>
              <span>{{ form.processing ? 'پاشەکەوت دەکرێت...' : 'پاشەکەوتکردن' }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- Main Split Workspace -->
      <div :class="['grid gap-5 items-start', showPreview ? 'grid-cols-1 xl:grid-cols-12' : 'grid-cols-1 w-full']">
        <!-- EDITOR COLUMN -->
        <div :class="showPreview ? 'xl:col-span-6 space-y-4' : 'space-y-4'">
          <!-- Section Switcher Tabs -->
          <div class="bg-white rounded-2xl border border-slate-200 p-1.5 flex items-center gap-1.5 shadow-xs">
            <button
              type="button"
              @click="activeSection = 'header'"
              :class="[
                'flex-1 py-2.5 px-3 rounded-xl text-sm sm:text-base font-bold transition cursor-pointer',
                activeSection === 'header' ? 'bg-slate-800 text-white' : 'text-slate-700 hover:bg-slate-100',
              ]"
            >
              🏛️ سەرپەڕە و ڕێکخستن
            </button>
            <button
              type="button"
              @click="activeSection = 'questions'"
              :class="[
                'flex-1 py-2.5 px-3 rounded-xl text-sm sm:text-base font-bold transition cursor-pointer',
                activeSection === 'questions' ? 'bg-indigo-600 text-white' : 'text-slate-700 hover:bg-slate-100',
              ]"
            >
              📋 پرسیارەکان ({{ fmtNum(form.questions.length) }})
            </button>
            <button
              type="button"
              @click="activeSection = 'footer'"
              :class="[
                'flex-1 py-2.5 px-3 rounded-xl text-sm sm:text-base font-bold transition cursor-pointer',
                activeSection === 'footer' ? 'bg-slate-800 text-white' : 'text-slate-700 hover:bg-slate-100',
              ]"
            >
              ✍️ ژێرپەڕە و واژوو
            </button>
          </div>

          <!-- SECTION 1: HEADER & SETTINGS -->
          <div v-show="activeSection === 'header'" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-5">
            <!-- Exam Type & Language Row -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">جۆری تاقیکردنەوە</label>
                <div class="grid grid-cols-2 gap-2">
                  <button
                    type="button"
                    @click="form.exam_type = 'theory'"
                    :class="[
                      'py-2.5 px-3 rounded-xl text-sm font-bold border transition cursor-pointer',
                      form.exam_type === 'theory'
                        ? 'bg-indigo-600 text-white border-indigo-600'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100',
                    ]"
                  >
                    📘 تیۆری
                  </button>
                  <button
                    type="button"
                    :disabled="!subject.practically"
                    @click="subject.practically && (form.exam_type = 'practical')"
                    :class="[
                      'py-2.5 px-3 rounded-xl text-sm font-bold border transition',
                      !subject.practically
                        ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                        : form.exam_type === 'practical'
                        ? 'bg-emerald-600 text-white border-emerald-600 cursor-pointer'
                        : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100 cursor-pointer',
                    ]"
                    :title="subject.practically ? 'تاقیکردنەوەی پڕاکتیکی' : 'ئەم بابەتە تەنها تیۆرییە'"
                  >
                    💻 پڕاکتیکی
                  </button>
                </div>
              </div>

              <div>
                <label class="block text-sm font-bold text-slate-700 mb-2">زمانی ئەسیلە و ئاراستەی پەڕە</label>
                <div class="grid grid-cols-3 gap-2">
                  <button
                    type="button"
                    @click="applyLanguageDefaults('en')"
                    :class="[
                      'py-2.5 px-2 rounded-xl text-sm font-bold border transition cursor-pointer',
                      form.language === 'en' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-700 border-slate-200',
                    ]"
                  >
                    English
                  </button>
                  <button
                    type="button"
                    @click="applyLanguageDefaults('ku')"
                    :class="[
                      'py-2.5 px-2 rounded-xl text-sm font-bold border transition cursor-pointer',
                      form.language === 'ku' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-700 border-slate-200',
                    ]"
                  >
                    کوردی
                  </button>
                  <button
                    type="button"
                    @click="applyLanguageDefaults('ar')"
                    :class="[
                      'py-2.5 px-2 rounded-xl text-sm font-bold border transition cursor-pointer',
                      form.language === 'ar' ? 'bg-slate-800 text-white border-slate-800' : 'bg-slate-50 text-slate-700 border-slate-200',
                    ]"
                  >
                    عربي
                  </button>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ناوی پەیمانگە</label>
                <input
                  :value="form.institute_name"
                  @input="form.institute_name = capitalizeHeaderFieldWords($event.target.value)"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ناونیشانی تاقیکردنەوە</label>
                <input
                  :value="form.title"
                  @input="form.title = capitalizeHeaderFieldWords($event.target.value)"
                  type="text"
                  placeholder="First Course Exam"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">قۆناغ و بەش (Stage)</label>
                <input
                  :value="form.stage_label"
                  @input="form.stage_label = capitalizeHeaderFieldWords($event.target.value)"
                  type="text"
                  placeholder="5th Programming"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ناوی بابەت (Subject)</label>
                <input
                  :value="form.subject_label"
                  @input="form.subject_label = capitalizeHeaderFieldWords($event.target.value)"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">کاتی تاقیکردنەوە (Time)</label>
                <input
                  :value="form.exam_time"
                  @input="form.exam_time = capitalizeHeaderFieldWords($event.target.value)"
                  type="text"
                  placeholder="1 Hour"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">بەروار (Date)</label>
                <input
                  v-model="form.exam_date"
                  type="date"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">ساڵی خوێندن (Year)</label>
                <input
                  v-model="form.academic_year"
                  type="text"
                  placeholder="2026 – 2027"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">کۆی نمرە (Total Marks)</label>
                <input
                  v-model.number="form.total_marks"
                  type="number"
                  step="0.5"
                  min="0"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                />
              </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">
                  قەبارەی فۆنت لە چاپ و Word: <span class="text-indigo-600">{{ form.font_size }}pt</span>
                </label>
                <input
                  v-model.number="form.font_size"
                  type="range"
                  min="9"
                  max="20"
                  step="1"
                  class="w-full accent-indigo-600 cursor-pointer"
                />
              </div>
              <div>
                <label class="block text-sm font-bold text-slate-700 mb-1.5">دۆخی ئەسیلە</label>
                <select
                  v-model="form.status"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
                >
                  <option value="draft">ڕەشنووس (Draft)</option>
                  <option value="final">ئامادە بۆ چاپ (Final)</option>
                </select>
              </div>
            </div>

            <div class="flex items-center gap-2.5 pt-1">
              <input
                id="show_student_info"
                v-model="form.show_student_info"
                type="checkbox"
                class="w-5 h-5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500 cursor-pointer"
              />
              <label for="show_student_info" class="text-sm font-semibold text-slate-700 cursor-pointer">
                پیشاندانی شوێنی ناو و گرووپی قوتابی لە سەرپەڕە (Name & Group)
              </label>
            </div>

            <div>
              <label class="block text-sm font-bold text-slate-700 mb-1.5">تێبینی گشتی (ئارەزوومەندانە)</label>
              <textarea
                v-model="form.note"
                rows="2"
                placeholder="بۆ نموونە: Answer all questions. Mobile phones are not allowed."
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base focus:border-indigo-500 focus:ring-indigo-500"
              ></textarea>
            </div>
          </div>

          <!-- SECTION 2: QUESTIONS BUILDER -->
          <div v-show="activeSection === 'questions'" class="space-y-4">
            <!-- Quick Add Question Palette -->
            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs">
              <div class="text-sm font-bold text-slate-700 mb-3 flex items-center justify-between gap-2 flex-wrap">
                <span>➕ زیادکردنی پرسیاری نوێ (جۆرەکەی هەڵبژێرە):</span>
                <div v-if="form.questions.length > 0" class="flex items-center gap-1.5">
                  <button
                    type="button"
                    @click="setAllQuestionsCollapsed(true)"
                    class="px-2.5 py-1 rounded-lg text-xs font-bold bg-slate-100 text-slate-700 border border-slate-200 hover:bg-slate-200 transition cursor-pointer"
                  >
                    شاردنەوەی هەموو
                  </button>
                  <button
                    type="button"
                    @click="setAllQuestionsCollapsed(false)"
                    class="px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 hover:bg-indigo-100 transition cursor-pointer"
                  >
                    کردنەوەی هەموو
                  </button>
                </div>
              </div>
              <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
                <button
                  v-for="qt in questionTypes"
                  :key="qt.key"
                  type="button"
                  @click="addQuestion(qt.key)"
                  class="flex items-center justify-center gap-1.5 bg-slate-50 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 hover:border-indigo-300 rounded-xl py-2.5 px-3 text-sm font-bold transition cursor-pointer"
                >
                  <span>{{ qt.icon }}</span>
                  <span class="truncate">{{ qt.label }}</span>
                </button>
              </div>
            </div>

            <!-- Empty Questions Hint -->
            <div
              v-if="form.questions.length === 0"
              class="bg-white rounded-2xl border border-dashed border-slate-300 p-10 text-center"
            >
              <div class="text-4xl mb-2">📋</div>
              <p class="text-base font-bold text-slate-700">هێشتا هیچ پرسیارێکت زیاد نەکردووە</p>
              <p class="text-sm text-slate-500 mt-1">لە سەرەوە جۆری پرسیارێک هەڵبژێرە، یان کلیک لە «✨ نموونەی ئامادە» بکە.</p>
            </div>

            <!-- Questions Cards -->
            <div
              v-for="(q, qIdx) in form.questions"
              :key="q.id || qIdx"
              class="bg-white rounded-2xl border border-slate-200 shadow-xs overflow-hidden"
            >
              <!-- Question Card Header -->
              <div class="bg-slate-50 border-b border-slate-200 px-4 py-3 flex flex-wrap items-center justify-between gap-2">
                <div class="flex items-center gap-2.5">
                  <span class="bg-indigo-600 text-white text-sm font-bold px-3 py-0.5 rounded-lg">
                    {{ previewLabels.qPrefix }}{{ fmtNum(qIdx + 1) }}\
                  </span>
                  <span class="text-sm font-bold text-slate-700">{{ questionTypeName(q.type) }}</span>
                </div>

                <div class="flex items-center gap-1.5">
                  <div class="flex items-center gap-1.5 bg-white border border-slate-200 rounded-lg px-2.5 py-1">
                    <span class="text-sm font-bold text-slate-600">نمرە:</span>
                    <input
                      v-model.number="q.marks"
                      type="number"
                      step="0.5"
                      min="0"
                      class="w-16 text-sm font-bold text-slate-800 border-0 p-0 focus:ring-0 text-center"
                    />
                  </div>
                  <button
                    type="button"
                    @click="moveQuestion(qIdx, -1)"
                    :disabled="qIdx === 0"
                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 disabled:opacity-30 text-sm cursor-pointer"
                    title="سەرخستن"
                  >
                    ↑
                  </button>
                  <button
                    type="button"
                    @click="moveQuestion(qIdx, 1)"
                    :disabled="qIdx === form.questions.length - 1"
                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 disabled:opacity-30 text-sm cursor-pointer"
                    title="دابەزاندن"
                  >
                    ↓
                  </button>
                  <button
                    type="button"
                    @click="duplicateQuestion(qIdx)"
                    class="w-8 h-8 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-sm cursor-pointer"
                    title="کۆپیکردن"
                  >
                    📋
                  </button>
                  <button
                    type="button"
                    @click="toggleQuestionCollapse(q, qIdx)"
                    class="h-8 px-2.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-xs font-bold cursor-pointer"
                    :title="isQuestionCollapsed(q, qIdx) ? 'کردنەوەی پرسیار' : 'شاردنەوەی پرسیار'"
                  >
                    {{ isQuestionCollapsed(q, qIdx) ? 'کردنەوە ▾' : 'شاردنەوە ▴' }}
                  </button>
                  <button
                    type="button"
                    @click="removeQuestion(qIdx)"
                    class="w-8 h-8 rounded-lg bg-rose-50 border border-rose-200 text-rose-600 hover:bg-rose-600 hover:text-white text-sm cursor-pointer"
                    title="سڕینەوە"
                  >
                    ✕
                  </button>
                </div>
              </div>

              <!-- Question Card Body -->
              <div v-show="!isQuestionCollapsed(q, qIdx)" class="p-4 space-y-3.5">
                <!-- Question Title + Image Upload -->
                <div class="flex flex-col sm:flex-row gap-2.5">
                  <input
                    v-model="q.title"
                    type="text"
                    :dir="isRtl ? 'rtl' : 'ltr'"
                    data-math-scope="title"
                    placeholder="سەردێڕی پرسیار..."
                    class="flex-1 rounded-xl border border-slate-300 px-3.5 py-2.5 text-base font-semibold focus:border-indigo-500 focus:ring-indigo-500"
                  />
                  <label
                    class="inline-flex items-center justify-center gap-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 border border-slate-200 rounded-xl px-4 py-2.5 text-sm font-bold cursor-pointer shrink-0 transition"
                  >
                    <span>{{ uploadingIndex === qIdx ? '⏳...' : '🖼️ وێنە' }}</span>
                    <input type="file" accept="image/*" class="hidden" @change="(e) => handleImageUpload(e, qIdx)" />
                  </label>
                </div>

                <!-- Uploaded Image Preview + Size & Position Controls -->
                <div v-if="q.image_url" class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-3">
                  <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                      <img
                        :src="q.image_url"
                        alt="Attached"
                        class="h-16 w-auto rounded border border-slate-200 bg-white object-contain"
                      />
                      <span class="text-xs font-semibold text-slate-600">
                        قەبارە: {{ q.image_scale || 75 }}% — شوێن: {{ (q.image_position || 'below') === 'above' ? 'سەرەوەی پرسیار' : 'ژێر پرسیار' }}
                      </span>
                    </div>
                    <button
                      type="button"
                      @click="q.image_url = ''"
                      class="text-sm font-bold text-rose-600 hover:underline cursor-pointer shrink-0"
                    >
                      لابردنی وێنە
                    </button>
                  </div>

                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2 border-t border-slate-200/80">
                    <div>
                      <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-1">
                        <span>گەورە و بچووکی وێنە:</span>
                        <span>{{ q.image_scale || 75 }}%</span>
                      </div>
                      <input
                        type="range"
                        min="20"
                        max="100"
                        step="5"
                        :value="q.image_scale || 75"
                        @input="(e) => (q.image_scale = Number(e.target.value))"
                        class="w-full accent-indigo-600 cursor-pointer"
                      />
                      <div class="flex items-center gap-1.5 mt-1.5">
                        <button
                          type="button"
                          @click="q.image_scale = 35"
                          class="px-2 py-0.5 rounded border text-xs font-bold cursor-pointer"
                          :class="(q.image_scale || 75) === 35 ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300'"
                        >
                          بچووک %٣٥
                        </button>
                        <button
                          type="button"
                          @click="q.image_scale = 60"
                          class="px-2 py-0.5 rounded border text-xs font-bold cursor-pointer"
                          :class="(q.image_scale || 75) === 60 ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300'"
                        >
                          ناوەند %٦٠
                        </button>
                        <button
                          type="button"
                          @click="q.image_scale = 85"
                          class="px-2 py-0.5 rounded border text-xs font-bold cursor-pointer"
                          :class="(q.image_scale || 75) === 85 ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300'"
                        >
                          گەورە %٨٥
                        </button>
                        <button
                          type="button"
                          @click="q.image_scale = 100"
                          class="px-2 py-0.5 rounded border text-xs font-bold cursor-pointer"
                          :class="(q.image_scale || 75) === 100 ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300'"
                        >
                          تەواو %١٠٠
                        </button>
                      </div>
                    </div>

                    <div>
                      <span class="block text-xs font-bold text-slate-700 mb-1">شوێنی وێنە لە پرسیاردا:</span>
                      <div class="grid grid-cols-2 gap-1.5">
                        <button
                          type="button"
                          @click="q.image_position = 'below'"
                          class="py-1.5 px-2.5 rounded-lg border text-xs font-bold cursor-pointer transition"
                          :class="(q.image_position || 'below') === 'below' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'"
                        >
                          ↓ لە ژێر پرسیارەکەوە
                        </button>
                        <button
                          type="button"
                          @click="q.image_position = 'above'"
                          class="py-1.5 px-2.5 rounded-lg border text-xs font-bold cursor-pointer transition"
                          :class="(q.image_position || 'below') === 'above' ? 'bg-indigo-600 text-white border-indigo-600' : 'bg-white text-slate-700 border-slate-300 hover:bg-slate-100'"
                        >
                          ↑ لە سەرەوەی پرسیار
                        </button>
                      </div>
                    </div>
                  </div>
                </div>

                <!-- TYPE: MCQ -->
                <div v-if="q.type === 'mcq'" class="space-y-3">
                  <div
                    v-for="(item, iIdx) in q.items"
                    :key="iIdx"
                    class="bg-slate-50/80 border border-slate-200 rounded-xl p-3.5 space-y-2.5"
                  >
                    <div class="flex items-center gap-2">
                      <span class="text-sm font-bold text-slate-600 w-6">{{ iIdx + 1 }}.</span>
                      <input
                        v-model="item.text"
                        type="text"
                        :dir="isRtl ? 'rtl' : 'ltr'"
                        placeholder="دەقی پرسیار..."
                        class="flex-1 rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                      />
                      <button
                        type="button"
                        @click="q.items.splice(iIdx, 1)"
                        class="text-rose-500 hover:text-rose-700 text-sm font-bold px-2 cursor-pointer"
                      >
                        ✕
                      </button>
                    </div>
                    <div class="grid grid-cols-2 gap-2 pr-6">
                      <input
                        v-for="(opt, oIdx) in item.options"
                        :key="oIdx"
                        v-model="item.options[oIdx]"
                        type="text"
                        :dir="isRtl ? 'rtl' : 'ltr'"
                        :placeholder="`بژاردەی ${oIdx + 1}`"
                        class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-sm"
                      />
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="q.items.push({ text: '', options: ['', '', '', ''] })"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی خاڵی هەڵبژاردن
                  </button>
                </div>

                <!-- TYPE: TRUE / FALSE -->
                <div v-else-if="q.type === 'true_false'" class="space-y-2.5">
                  <label class="inline-flex items-center gap-2 text-sm text-slate-700 font-semibold cursor-pointer">
                    <input v-model="q.show_tf_box" type="checkbox" class="w-4 h-4 rounded border-slate-300 text-indigo-600" />
                    پیشاندانی کەوانەی وەڵام ( &nbsp; ) لە پێش هەر خاڵێک
                  </label>
                  <div v-for="(item, iIdx) in q.items" :key="iIdx" class="flex items-center gap-2">
                    <span class="text-sm font-bold text-slate-600 w-6">{{ iIdx + 1 }}.</span>
                    <input
                      v-model="item.text"
                      type="text"
                      :dir="isRtl ? 'rtl' : 'ltr'"
                      placeholder="دەستەواژە..."
                      class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <button
                      type="button"
                      @click="q.items.splice(iIdx, 1)"
                      class="text-rose-500 hover:text-rose-700 text-sm font-bold px-2 cursor-pointer"
                    >
                      ✕
                    </button>
                  </div>
                  <button
                    type="button"
                    @click="q.items.push({ text: '' })"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی دەستەواژە
                  </button>
                </div>

                <!-- TYPE: CODE OUTPUT -->
                <div v-else-if="q.type === 'code_output'" class="space-y-3">
                    <div
                      v-for="(block, cIdx) in q.code_blocks"
                      :key="cIdx"
                      class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2.5"
                    >
                      <div class="flex items-center justify-between gap-2">
                        <span class="text-sm font-bold text-indigo-700">کۆدی ژمارە {{ fmtNum(cIdx + 1) }}</span>
                      <div class="flex items-center gap-2">
                        <input
                          v-model="block.output_label"
                          type="text"
                          dir="ltr"
                          placeholder="Output:"
                          class="w-32 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm font-mono"
                        />
                        <button
                          type="button"
                          @click="q.code_blocks.splice(cIdx, 1)"
                          class="text-rose-500 hover:text-rose-700 text-sm font-bold cursor-pointer"
                        >
                          ✕
                        </button>
                      </div>
                    </div>
                    <textarea
                      v-model="block.code"
                      rows="5"
                      dir="ltr"
                      placeholder="public class Main { ... }"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-mono text-left"
                    ></textarea>
                  </div>
                  <button
                    type="button"
                    @click="q.code_blocks.push({ code: '', output_label: 'Output:' })"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی کۆدێکی تر
                  </button>
                </div>

                <!-- TYPE: SUB-QUESTIONS (A\, B\) -->
                <div v-else-if="q.type === 'sub_questions'" class="space-y-3">
                  <div
                    v-for="(sub, sIdx) in q.sub_questions"
                    :key="sIdx"
                    class="bg-slate-50 border border-slate-200 rounded-xl p-3.5 space-y-2.5"
                  >
                    <div class="flex flex-wrap items-center gap-2">
                      <input
                        v-model="sub.label"
                        type="text"
                        class="w-14 text-center font-bold rounded-lg border border-slate-300 bg-white py-1.5 text-sm"
                        placeholder="A"
                      />
                      <input
                        v-model="sub.text"
                        type="text"
                        :dir="isRtl ? 'rtl' : 'ltr'"
                        placeholder="دەقی لقی پرسیار..."
                        class="flex-1 min-w-[180px] rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                      />
                      <div class="flex items-center gap-1.5">
                        <span class="text-sm text-slate-600">نمرە:</span>
                        <input
                          v-model.number="sub.marks"
                          @input="syncSubQuestionMarks(q)"
                          type="number"
                          step="0.5"
                          min="0"
                          class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1.5 text-sm text-center font-bold"
                        />
                      </div>
                      <button
                        type="button"
                        @click="q.sub_questions.splice(sIdx, 1); syncSubQuestionMarks(q)"
                        class="text-rose-500 hover:text-rose-700 text-sm font-bold cursor-pointer"
                      >
                        ✕
                      </button>
                    </div>
                    <div class="flex flex-wrap items-center gap-4 text-sm text-slate-700 pr-2">
                      <label class="flex items-center gap-2">
                        <span>ژمارەی هێڵی وەڵام:</span>
                        <input
                          v-model.number="sub.answer_lines"
                          type="number"
                          min="0"
                          max="15"
                          class="w-16 rounded-lg border border-slate-300 bg-white px-2 py-1 text-sm text-center"
                        />
                      </label>
                      <label class="inline-flex items-center gap-2 cursor-pointer">
                        <input v-model="sub.numbered_lines" type="checkbox" class="w-4 h-4 rounded border-slate-300 text-indigo-600" />
                        <span>ژمارەدار بێت (1- , 2- , 3-)</span>
                      </label>
                      <label class="flex items-center gap-2">
                        <span>بۆشایی وەڵام:</span>
                        <select
                          :value="typeof sub.extra_spacing === 'number' ? sub.extra_spacing : (sub.extra_spacing ? 1 : 0)"
                          @change="(e) => (sub.extra_spacing = Number(e.target.value))"
                          class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-sm font-semibold"
                        >
                          <option :value="0">ئاسایی</option>
                          <option :value="1">مامناوەند</option>
                          <option :value="2">زۆر</option>
                          <option :value="3">زۆر زۆر</option>
                        </select>
                      </label>
                    </div>
                  </div>
                  <button
                    type="button"
                    @click="q.sub_questions.push({ label: previewLabels.letters[q.sub_questions.length] || String(q.sub_questions.length + 1), text: '', marks: 5, answer_lines: 0, numbered_lines: false, extra_spacing: 0 }); syncSubQuestionMarks(q)"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی لق (A\ , B\ , C\)
                  </button>
                </div>

                <!-- TYPE: FILL IN BLANKS -->
                <div v-else-if="q.type === 'fill_blank'" class="space-y-3">
                  <div class="bg-slate-50 border border-slate-200 rounded-xl p-3 space-y-1.5">
                    <label class="block text-sm font-bold text-slate-700">
                      وشەکانی سەرەوە (Word Bank — ئارەزوومەندانە):
                    </label>
                    <input
                      v-model="q.word_bank"
                      type="text"
                      :dir="isRtl ? 'rtl' : 'ltr'"
                      placeholder="بۆ نموونە: sheet, letters, backspace, delete, workbook, name box, save, column"
                      class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm"
                    />
                    <p class="text-xs text-slate-500">
                      وشەکان بە کۆما (,) لەیەک جیا بکەرەوە؛ خۆکارانە لە سەرەوەی پرسیارەکە لەناو کەوانە و بە بۆشایی ڕێک دەردەکەون.
                    </p>
                  </div>
                  <p class="text-sm text-slate-500">بۆ دروستکردنی بۆشایی لە ڕستەکاندا، هێڵی ژێرەوە (__________) بەکاربهێنە — زۆرترین ڕێژە ١٠ دانەیە.</p>
                  <div v-for="(item, iIdx) in q.items" :key="iIdx" class="flex items-center gap-2">
                    <span class="text-sm font-bold text-slate-600 w-6">{{ iIdx + 1 }}.</span>
                    <input
                      :value="item.text"
                      @input="(e) => onFillBlankInput(item, e)"
                      type="text"
                      :dir="isRtl ? 'rtl' : 'ltr'"
                      placeholder="بۆ نموونە: Java is an __________ language."
                      class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <button
                      type="button"
                      @click="q.items.splice(iIdx, 1)"
                      class="text-rose-500 hover:text-rose-700 text-sm font-bold px-2 cursor-pointer"
                    >
                      ✕
                    </button>
                  </div>
                  <button
                    type="button"
                    @click="q.items.push({ text: '' })"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی ڕستە
                  </button>
                </div>

                <!-- TYPE: MATCHING -->
                <div v-else-if="q.type === 'matching'" class="space-y-2.5">
                  <div v-for="(pair, pIdx) in q.pairs" :key="pIdx" class="grid grid-cols-11 gap-2 items-center">
                    <input
                      v-model="pair.left"
                      type="text"
                      :dir="isRtl ? 'rtl' : 'ltr'"
                      @focus="(e) => registerMathTarget(e.target, (v) => (pair.left = v), () => pair.left)"
                      :placeholder="`ستوونی A (${fmtNum(pIdx + 1)})`"
                      class="col-span-5 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <input
                      v-model="pair.right"
                      type="text"
                      :dir="isRtl ? 'rtl' : 'ltr'"
                      @focus="(e) => registerMathTarget(e.target, (v) => (pair.right = v), () => pair.right)"
                      :placeholder="`ستوونی B (${String.fromCharCode(65 + pIdx)})`"
                      class="col-span-5 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <button
                      type="button"
                      @click="q.pairs.splice(pIdx, 1)"
                      class="col-span-1 text-rose-500 hover:text-rose-700 text-sm font-bold cursor-pointer"
                    >
                      ✕
                    </button>
                  </div>
                  <button
                    type="button"
                    @click="q.pairs.push({ left: '', right: '' })"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی جووتێکی تر
                  </button>
                </div>

                <!-- TYPE: PRACTICAL TASK -->
                <div v-else-if="q.type === 'practical_task'" class="space-y-3">
                  <textarea
                    v-model="q.body"
                    rows="3"
                    :dir="isRtl ? 'rtl' : 'ltr'"
                    placeholder="وەسفی ئەرکی پڕاکتیکی و داواکاری سەرەکی..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                  ></textarea>
                  <div v-for="(step, sIdx) in q.steps" :key="sIdx" class="flex items-center gap-2">
                    <span class="text-sm font-bold text-slate-600 w-6">{{ sIdx + 1 }}.</span>
                    <input
                      v-model="step.text"
                      type="text"
                      :dir="isRtl ? 'rtl' : 'ltr'"
                      placeholder="هەنگاو یان مەرجی جێبەجێکردن..."
                      class="flex-1 rounded-lg border border-slate-300 px-3 py-2 text-sm"
                    />
                    <input
                      v-model.number="step.marks"
                      @input="syncSubQuestionMarks(q)"
                      type="number"
                      step="0.5"
                      min="0"
                      placeholder="نمرە"
                      class="w-18 rounded-lg border border-slate-300 px-2 py-2 text-sm text-center font-bold"
                    />
                    <button
                      type="button"
                      @click="q.steps.splice(sIdx, 1); syncSubQuestionMarks(q)"
                      class="text-rose-500 hover:text-rose-700 text-sm font-bold cursor-pointer"
                    >
                      ✕
                    </button>
                  </div>
                  <button
                    type="button"
                    @click="q.steps.push({ text: '', marks: 5 }); syncSubQuestionMarks(q)"
                    class="text-sm font-bold text-indigo-600 hover:text-indigo-800 cursor-pointer"
                  >
                    + زیادکردنی هەنگاو / مەرج
                  </button>
                </div>

                <!-- TYPE: ESSAY -->
                <div v-else class="space-y-2.5">
                  <textarea
                    v-model="q.body"
                    rows="3"
                    :dir="isRtl ? 'rtl' : 'ltr'"
                    @focus="(e) => registerMathTarget(e.target, (v) => (q.body = v), () => q.body)"
                    placeholder="دەقی پرسیارەکە لێرە بنووسە..."
                    class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"
                  ></textarea>
                  <label class="inline-flex items-center gap-2 text-sm text-slate-700 font-semibold">
                    <span>ژمارەی هێڵی وەڵام:</span>
                    <input
                      v-model.number="q.answer_lines"
                      type="number"
                      min="0"
                      max="15"
                      class="w-16 rounded-lg border border-slate-300 px-2 py-1 text-sm text-center"
                    />
                  </label>
                </div>
              </div>
            </div>
          </div>

          <!-- SECTION 3: FOOTER -->
          <div v-show="activeSection === 'footer'" class="bg-white rounded-2xl border border-slate-200 p-5 shadow-xs space-y-5">
            <div>
              <label class="block text-sm font-bold text-slate-700 mb-1.5">دەقی هیوای سەرکەوتن</label>
              <input
                v-model="form.good_luck_text"
                type="text"
                placeholder="::Good Luck::"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base"
              />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
              <div class="space-y-2.5">
                <label class="block text-sm font-bold text-slate-700">ناونیشانی واژووی یەکەم (Examiner)</label>
                <input
                  v-model="form.examiner_label"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base"
                />
                <label class="block text-sm font-bold text-slate-700">ناوی مامۆستا (Examiner Name)</label>
                <input
                  v-model="form.examiner_name"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base"
                />
              </div>

              <div class="space-y-2.5">
                <label class="block text-sm font-bold text-slate-700">ناونیشانی واژووی دووەم (Member)</label>
                <input
                  v-model="form.member_label"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base"
                />
                <label class="block text-sm font-bold text-slate-700">ناوی ئەندامی لیژنە (Member Name)</label>
                <input
                  v-model="form.member_name"
                  type="text"
                  class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-base"
                />
              </div>
            </div>
          </div>
        </div>

        <!-- LIVE A4 PREVIEW COLUMN -->
        <div v-if="showPreview" class="xl:col-span-6">
          <div class="bg-slate-200/80 rounded-2xl p-3.5 sm:p-4 border border-slate-300/80 sticky top-24 max-h-[84vh] overflow-y-auto">
            <div class="flex items-center justify-between mb-3 px-1">
              <span class="text-sm font-bold text-slate-700">👁️ پێشبینینی ڕاستەوخۆی کڵێشەی A4</span>
              <span class="text-xs font-semibold text-slate-600">A4 (210×297mm) · {{ Math.round(previewScale * 100) }}%</span>
            </div>

            <!-- True A4 Viewport (Scales 210mm A4 sheet 1:1 like PDF/Word) -->
            <div ref="previewViewportRef" dir="ltr" class="w-full flex justify-center overflow-hidden">
              <div
                class="relative shrink-0"
                :style="{
                  width: `${Math.round(A4_WIDTH_PX * previewScale)}px`,
                  height: `${Math.ceil(previewSheetHeight * previewScale)}px`,
                }"
              >
                <!-- Simulated True A4 Sheet (Exact PDF/Word proportions) -->
                <div
                  ref="previewSheetRef"
                  :dir="isRtl ? 'rtl' : 'ltr'"
                  class="bg-white shadow-lg text-black absolute top-0 left-0 origin-top-left"
                  :style="{
                    width: `${A4_WIDTH_PX}px`,
                    minHeight: `${A4_MIN_HEIGHT_PX}px`,
                    padding: '8mm 9mm',
                    transform: `scale(${previewScale})`,
                    fontFamily: 'Calibri, \'Calibri Body\', \'Segoe UI\', Arial, sans-serif',
                    fontSize: `${form.font_size}pt`,
                    lineHeight: 1.45,
                  }"
                >
                  <!-- Outer Full-Page Frame (Header Thick Border + Body Thin Border) -->
                  <div class="relative flex flex-col" style="min-height: 277mm;">
                    <!-- THICK BORDERED HEADER BOX -->
                    <div class="relative border-[2.8px] border-black px-[10px] py-[5px]">
                      <div class="grid grid-cols-[42%_16%_42%] items-center gap-0">
                        <!-- Start Column: Institute, Stage, Exam Title, Name & Group -->
                        <div class="min-w-0" :class="isRtl ? 'text-right pl-[8px]' : 'text-left pr-[8px]'">
                          <div class="font-bold leading-[1.24] mb-[2px] break-words" :style="{ fontSize: `${form.font_size + 0.5}pt` }">
                            <bdi>{{ form.institute_name }}</bdi>
                          </div>
                          <div class="font-bold leading-[1.24] mb-[2px] break-words" :style="{ fontSize: `${form.font_size + 0.5}pt` }">
                            {{ previewLabels.stage }} <bdi>{{ form.stage_label || '—' }}</bdi>
                          </div>
                          <div class="font-bold leading-[1.24] mb-[2px] whitespace-nowrap" :style="{ fontSize: `${form.font_size + 0.5}pt` }">
                            <bdi>{{ previewTitleWithType }}</bdi>
                          </div>
                          <div
                            v-if="form.show_student_info"
                            class="font-bold leading-[1.24] mt-[2px] flex items-baseline gap-[3px] w-full relative z-10 whitespace-nowrap"
                            :style="{ fontSize: `${form.font_size}pt` }"
                          >
                            <span class="shrink-0">{{ previewLabels.name }}</span>
                            <span class="w-[155px] min-w-[70px] shrink border-b-[2.2px] border-dotted border-black inline-block"></span>
                            <span class="shrink-0">{{ previewLabels.group }}</span>
                            <span class="w-[18px] shrink-0 border-b-[2.2px] border-dotted border-black inline-block"></span>
                          </div>
                        </div>

                        <!-- Center Column: Logo Only -->
                        <div class="flex items-center justify-center text-center">
                          <img :src="logoUrl" alt="PIR" class="w-[112px] h-[112px] object-contain" />
                        </div>

                        <!-- End Column: Subject, Time, Date, Year -->
                        <div class="min-w-0" :class="isRtl ? 'text-right pr-[8px]' : 'text-left pl-[8px]'">
                          <div class="font-bold leading-[1.24] mb-[2px] break-words" :style="{ fontSize: `${form.font_size + 0.5}pt` }">
                            {{ previewLabels.subject }} <bdi>{{ form.subject_label || '—' }}</bdi>
                          </div>
                          <div class="font-bold leading-[1.24] mb-[2px] break-words" :style="{ fontSize: `${form.font_size + 0.5}pt` }">
                            {{ previewLabels.time }} <bdi>{{ localizeDigits(form.exam_time || '1 Hour', form.language) }}</bdi>
                          </div>
                          <div class="font-bold leading-[1.24] mb-[2px] break-words" :style="{ fontSize: `${form.font_size + 0.5}pt` }">
                            {{ previewLabels.date }} <bdi dir="ltr">{{ formattedPreviewDate }}</bdi>
                          </div>
                          <div
                            class="font-bold leading-[1.24] whitespace-nowrap mb-0"
                            :class="isRtl ? 'pl-[46px]' : 'pr-[46px]'"
                            :style="{ fontSize: `${form.font_size + 0.5}pt` }"
                          >
                            <template v-if="form.language === 'en'">{{ previewLabels.year }} ({{ formatAcademicYear(form.academic_year) }})</template>
                            <template v-else>{{ previewLabels.year }} <bdi dir="ltr">({{ localizeDigits(formatAcademicYear(form.academic_year), form.language) }})</bdi></template>
                          </div>
                        </div>
                      </div>

                      <!-- Overlapping Score Circle on Bottom-End Border -->
                      <div
                        class="w-[84px] h-[84px] rounded-full border-[1.2px] border-black bg-transparent flex flex-col justify-end items-center pb-[12px] absolute -bottom-[43px] z-10 pointer-events-none"
                        :class="isRtl ? 'left-[4px]' : 'right-[4px]'"
                      >
                        <span class="font-bold leading-none" :style="{ fontSize: `${form.font_size + 0.5}pt` }">{{ fmtNum(form.total_marks) }}</span>
                      </div>
                    </div>

                    <!-- THIN BORDERED BODY BOX -->
                    <div class="flex-1 border-x-[1.2px] border-b-[1.2px] border-black px-[14px] pt-[20px] pb-[18px] flex flex-col">
                      <div class="flex-1">
                        <!-- Optional Note -->
                        <div
                          v-if="form.note"
                          class="italic text-slate-800 mb-2"
                          :class="isRtl ? 'pl-[98px]' : 'pr-[98px]'"
                          :style="{ fontSize: `${Math.max(9, form.font_size - 0.5)}pt` }"
                        >
                          <strong>{{ previewLabels.note }}</strong> {{ form.note }}
                        </div>

                        <!-- Questions Preview -->
                        <div v-if="form.questions.length === 0" class="py-12 text-center text-slate-400 text-sm italic">
                          پرسیارەکان لێرە دەردەکەون...
                        </div>

                        <div v-for="(q, qIdx) in form.questions" :key="q.id || qIdx">
                          <hr v-if="qIdx > 0" class="border-0 border-t-[1.3px] border-dashed border-black my-3" />

                          <div class="py-1">
                            <div
                              class="flex items-baseline justify-between gap-2 mb-2"
                              :class="qIdx === 0 ? (isRtl ? 'pl-[96px]' : 'pr-[96px]') : ''"
                            >
                              <div class="font-bold text-[1.02em]">
                                {{ previewLabels.qPrefix }}{{ fmtNum(qIdx + 1) }}\ {{ q.title }}
                              </div>
                              <div v-if="q.marks > 0" class="font-bold whitespace-nowrap">
                                {{ formatMarksLabel(q.marks) }}
                              </div>
                            </div>

                      <!-- Image Above Question Body -->
                      <div v-if="q.image_url && (q.image_position || 'below') === 'above'" class="text-center my-2.5">
                        <img
                          :src="q.image_url"
                          alt="Figure"
                          :style="{ maxWidth: `${q.image_scale || 75}%`, maxHeight: `${Math.round(((q.image_scale || 75) / 100) * 320)}px` }"
                          class="mx-auto border border-slate-300 rounded p-0.5 object-contain"
                        />
                      </div>

                      <!-- MCQ Preview -->
                  <div v-if="q.type === 'mcq'" class="space-y-3" :class="isRtl ? 'pr-2' : 'pl-2'">
                    <div v-for="(item, iIdx) in q.items" :key="iIdx">
                      <div class="mb-1">
                        <span>{{ fmtNum(iIdx + 1) }}. </span>
                        <span>{{ item.text }}</span>
                      </div>
                        <div
                          v-if="item.options?.filter((o) => o && o.trim()).length"
                          class="font-bold text-[0.98em] leading-relaxed flex flex-wrap items-center gap-x-5 gap-y-1"
                          :class="isRtl ? 'pr-4' : 'pl-4'"
                        >
                          <span>(</span>
                          <template
                            v-for="(opt, oIdx) in item.options.filter((o) => o && o.trim())"
                            :key="oIdx"
                          >
                            <span
                              :set="(cleanOpt = opt.trim().startsWith('-') ? opt.trim().slice(1).trim() : opt.trim())"
                            >
                              {{ capitalizeEnglishWords(cleanOpt, form.language) }}
                            </span>
                            <span v-if="oIdx < item.options.filter((o) => o && o.trim()).length - 1">,</span>
                          </template>
                          <span>)</span>
                        </div>
                        </div>
                      </div>

                  <!-- True / False Preview -->
                  <div v-else-if="q.type === 'true_false'" class="space-y-3.5 mt-2" :class="isRtl ? 'pr-2' : 'pl-2'">
                    <div v-for="(item, iIdx) in q.items" :key="iIdx">
                      <span v-if="q.show_tf_box">( &nbsp;&nbsp; ) </span><strong class="me-1.5">{{ fmtNum(iIdx + 1) }}.</strong>
                      <span>{{ item.text }}</span>
                    </div>
                  </div>

                      <!-- Code Output Preview -->
                      <div v-else-if="q.type === 'code_output'" class="grid grid-cols-2 gap-2.5 mt-1.5" dir="ltr">
                        <div
                          v-for="(block, cIdx) in q.code_blocks"
                          :key="cIdx"
                          class="border border-black rounded bg-white p-2.5 flex flex-col justify-between text-left"
                        >
                          <div>
                            <span class="inline-block text-[0.82em] font-bold text-black border border-black rounded px-1.5 mb-1">
                              {{ cIdx + 1 }}
                            </span>
                            <pre class="font-mono text-[0.8em] leading-snug whitespace-pre-wrap break-words m-0">{{ block.code }}</pre>
                          </div>
                          <div class="mt-2 pt-1.5 border-t border-dashed border-black font-bold text-[0.88em] min-h-[24px]">
                            {{ block.output_label || 'Output:' }}
                          </div>
                        </div>
                      </div>

                      <!-- Sub-questions Preview -->
                      <div v-else-if="q.type === 'sub_questions'" :class="isRtl ? 'pr-3' : 'pl-3'">
                        <div
                          v-for="(sub, sIdx) in q.sub_questions"
                          :key="sIdx"
                          :set="(spLevel = typeof sub.extra_spacing === 'number' ? sub.extra_spacing : (sub.extra_spacing ? 1 : 0))"
                          :class="[
                            spLevel === 3 ? 'mb-16' : spLevel === 2 ? 'mb-11' : spLevel === 1 ? 'mb-6' : 'mb-2.5',
                          ]"
                        >
                          <div class="flex items-baseline justify-between gap-2">
                            <div><strong>{{ sub.label || previewLabels.letters[sIdx] }}\</strong> {{ sub.text }}</div>
                            <div v-if="sub.marks > 0" class="font-bold whitespace-nowrap text-[0.95em]">
                              {{ formatMarksLabel(sub.marks) }}
                            </div>
                          </div>
                          <div
                            v-if="sub.answer_lines > 0"
                            :class="[
                              isRtl ? 'pr-5' : 'pl-5',
                              spLevel === 3 ? 'mt-5 space-y-6' : spLevel === 2 ? 'mt-4 space-y-4.5' : spLevel === 1 ? 'mt-3 space-y-3.5' : 'mt-1 space-y-1.5',
                            ]"
                          >
                        <div
                          v-for="l in sub.answer_lines"
                          :key="l"
                          :class="[
                            'flex items-end text-[0.92em]',
                            spLevel === 3 ? 'h-12' : spLevel === 2 ? 'h-10' : spLevel === 1 ? 'h-8' : 'h-5',
                          ]"
                        >
                          <span v-if="sub.numbered_lines">{{ fmtNum(l) }}-</span>
                        </div>
                          </div>
                          <div
                            v-else-if="spLevel > 0"
                            :class="spLevel === 3 ? 'h-24' : spLevel === 2 ? 'h-14' : 'h-8'"
                          ></div>
                        </div>
                      </div>

                      <!-- Fill Blanks Preview -->
                      <div v-else-if="q.type === 'fill_blank'" class="space-y-2.5" :class="isRtl ? 'pr-2' : 'pl-2'">
                        <div
                          v-if="parseWordBank(q.word_bank, form.language).length"
                          class="font-bold text-[0.98em] leading-relaxed flex flex-wrap items-center justify-center gap-x-5 gap-y-1.5 my-2 px-2"
                        >
                          <span>(</span>
                          <template v-for="(word, wIdx) in parseWordBank(q.word_bank, form.language)" :key="wIdx">
                            <span>{{ word }}</span>
                            <span v-if="wIdx < parseWordBank(q.word_bank, form.language).length - 1">,</span>
                          </template>
                          <span>)</span>
                        </div>
                        <div v-for="(item, iIdx) in q.items" :key="iIdx">
                          <strong>{{ fmtNum(iIdx + 1) }}. </strong>
                          <span>{{ clampUnderscores(item.text) }}</span>
                        </div>
                      </div>

                      <!-- Matching Preview (Plain Text Layout) -->
                      <div v-else-if="q.type === 'matching'" class="mt-2 space-y-2.5" :class="isRtl ? 'pr-3' : 'pl-3'">
                        <div class="grid grid-cols-2 gap-8 font-bold">
                          <div>{{ previewLabels.colA }}</div>
                          <div>{{ previewLabels.colB }}</div>
                        </div>
                        <div
                          v-for="(pair, pIdx) in q.pairs"
                          :key="pIdx"
                          class="grid grid-cols-2 gap-8"
                        >
                          <div>
                            <strong>{{ fmtNum(pIdx + 1) }}. </strong>
                            <span>{{ pair.left }}</span>
                          </div>
                          <div>
                            <strong>{{ String.fromCharCode(65 + pIdx) }}. </strong>
                            <span>{{ pair.right }}</span>
                          </div>
                        </div>
                      </div>

                      <!-- Practical Task Preview -->
                      <div v-else-if="q.type === 'practical_task'" :class="isRtl ? 'pr-2' : 'pl-2'">
                        <div v-if="q.body" class="whitespace-pre-line mb-1.5">{{ q.body }}</div>
                        <ol class="list-decimal space-y-1" :class="isRtl ? 'pr-5' : 'pl-5'">
                          <li v-for="(step, sIdx) in q.steps" :key="sIdx">
                            <span>{{ step.text }}</span>
                            <strong v-if="step.marks > 0"> {{ formatMarksLabel(step.marks) }}</strong>
                          </li>
                        </ol>
                      </div>

                      <!-- Image Below Question Body (Default) -->
                      <div v-if="q.image_url && (q.image_position || 'below') !== 'above'" class="text-center mt-2.5">
                        <img
                          :src="q.image_url"
                          alt="Figure"
                          :style="{ maxWidth: `${q.image_scale || 75}%`, maxHeight: `${Math.round(((q.image_scale || 75) / 100) * 320)}px` }"
                          class="mx-auto border border-slate-300 rounded p-0.5 object-contain"
                        />
                      </div>

                      <!-- Essay Preview -->
                      <div v-else :class="isRtl ? 'pr-2' : 'pl-2'">
                        <div v-if="q.body" class="whitespace-pre-line">{{ q.body }}</div>
                        <div v-if="q.answer_lines > 0" class="mt-1.5 space-y-1.5">
                          <div v-for="l in q.answer_lines" :key="l" class="h-5"></div>
                        </div>
                      </div>
                    </div>
                  </div>

                      </div>

                      <!-- Footer Preview (Anchored at bottom of A4 frame like PDF/Word) -->
                      <div class="mt-auto pt-2">
                        <hr class="border-0 border-t-[1.3px] border-dashed border-black my-3" />
                        <div
                          v-if="form.good_luck_text"
                          class="text-center font-bold mt-[6px] mb-[12px]"
                          :style="{ fontSize: `${form.font_size + 0.5}pt` }"
                        >
                          {{ form.good_luck_text }}
                        </div>
                        <div class="grid grid-cols-2 gap-5 text-center">
                          <div>
                            <div class="font-bold mb-[3px]">{{ form.examiner_label }}</div>
                            <div>{{ form.examiner_name }}</div>
                          </div>
                          <div>
                            <div class="font-bold mb-[3px]">{{ form.member_label }}</div>
                            <div>{{ form.member_name }}</div>
                          </div>
                        </div>
                      </div>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
    </Layout>
  </template>
