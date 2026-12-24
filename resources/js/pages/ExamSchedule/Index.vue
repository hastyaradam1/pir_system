<script setup>
import Layout from '@/layouts/AppLayout.vue'
import axios from 'axios'
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue'
import { route } from 'ziggy-js'
import { toast } from 'vue3-toastify'
import 'vue3-toastify/dist/index.css'

const props = defineProps({
  grades: { type: Array, default: () => [] },
  teachers: { type: Array, default: () => [] },
  schedules: { type: Array, default: () => [] },
  roomSummary: {
    type: Object,
    default: () => ({
      rooms: [],
      sectors_count: 10,
      sector_names: {},
      sector_grade_counts: {},
      grades_with_assignments: [],
      time_slots: [],
    }),
  },
  defaults: { type: Object, default: () => ({}) },
})

// Saved schedules list (local reactive copy)
const savedSchedules = ref([...props.schedules])
const activeScheduleId = ref(null)

// Exam Type State: 'theory' (تاقیکردنەوەی تیۆری) | 'practical' (تاقیکردنەوەی پراکتیکی)
const examType = ref('theory')
const isPracticalMode = computed(() => examType.value === 'practical')

// Shift State: 'evening' (دەوامی ئێواران) | 'morning' (دەوامی بەیانیان)
const activeShift = ref('evening')

const getEligibleSubjectsForType = (grade, type = examType.value) => {
  const subs = grade?.subjects || []
  return type === 'practical' ? subs.filter((s) => Boolean(s.practically)) : subs
}

const getEligibleSubjects = (grade) => getEligibleSubjectsForType(grade, examType.value)

const getScheduleExamType = (sched) => {
  const t = sched?.config?.exam_type || sched?.schedule_data?.exam_type || 'theory'
  return t === 'practical' ? 'practical' : 'theory'
}

const shiftGrades = computed(() =>
  props.grades.filter((g) => (g.shift || 'evening') === activeShift.value)
)

const shiftEligibleGrades = computed(() =>
  shiftGrades.value.filter((g) => getEligibleSubjects(g).length > 0)
)

const eveningGradesCount = computed(() =>
  props.grades.filter((g) => (g.shift || 'evening') === 'evening' && getEligibleSubjects(g).length > 0).length
)

const morningGradesCount = computed(() =>
  props.grades.filter((g) => g.shift === 'morning' && getEligibleSubjects(g).length > 0).length
)

const theoryShiftGradesCount = computed(() =>
  shiftGrades.value.filter((g) => getEligibleSubjectsForType(g, 'theory').length > 0).length
)

const practicalShiftGradesCount = computed(() =>
  shiftGrades.value.filter((g) => getEligibleSubjectsForType(g, 'practical').length > 0).length
)

const practicalShiftSubjectsCount = computed(() =>
  shiftGrades.value.reduce((sum, g) => sum + getEligibleSubjectsForType(g, 'practical').length, 0)
)

const shiftSavedSchedules = computed(() =>
  savedSchedules.value.filter(
    (s) => (s.config?.shift || 'evening') === activeShift.value && getScheduleExamType(s) === examType.value
  )
)

const theorySavedCount = computed(() =>
  savedSchedules.value.filter(
    (s) => (s.config?.shift || 'evening') === activeShift.value && getScheduleExamType(s) === 'theory'
  ).length
)

const practicalSavedCount = computed(() =>
  savedSchedules.value.filter(
    (s) => (s.config?.shift || 'evening') === activeShift.value && getScheduleExamType(s) === 'practical'
  ).length
)

const eveningSavedCount = computed(() =>
  savedSchedules.value.filter(
    (s) => (s.config?.shift || 'evening') === 'evening' && getScheduleExamType(s) === examType.value
  ).length
)

const morningSavedCount = computed(() =>
  savedSchedules.value.filter(
    (s) => s.config?.shift === 'morning' && getScheduleExamType(s) === examType.value
  ).length
)

// UI State
const activeTab = ref('dates') // dates | grades | pairs | rules
const activeOutputTab = ref('schedule') // schedule | proctoring | logs
const showConfigPanel = ref(true)
const isGenerating = ref(false)
const isSaving = ref(false)
const showTeacherNames = ref(true)
const hoveredTeacherIds = ref([])
const selectedCells = ref([]) // Array<{ rowIndex, gradeId }>
const activeGradeInspectId = ref(
  props.grades.find((g) => (g.shift || 'evening') === 'evening')?.id ?? props.grades[0]?.id ?? null
)

// Form / Config State
const instituteName = ref(props.defaults.institute_name || 'پەیمانگەی ڕانیەی ناحکومی')
const baseTitle = props.defaults.title || 'خشتەی تاقیکردنەوی تیۆری نیوەی وەرزی یەکەم ساڵی خوێندنی (٢٠٢٦ - ٢٠٢٧)'
const practicalBaseTitle =
  props.defaults.practical_title || 'خشتەی تاقیکردنەوەی پراکتیکی نیوەی وەرزی یەکەم ساڵی خوێندنی (٢٠٢٦ - ٢٠٢٧)'
const getDefaultTitle = (shift = activeShift.value, type = examType.value) => {
  const shiftLabel = shift === 'morning' ? 'دەوامی بەیانیان' : 'دەوامی ئێواران'
  const base = type === 'practical' ? practicalBaseTitle : baseTitle
  return `${base} - ${shiftLabel}`
}
const getDefaultNotes = (type = examType.value) => {
  if (type === 'practical') {
    return [...(props.defaults.practical_notes || props.defaults.notes || [])]
  }
  return [...(props.defaults.notes || [])]
}
const title = ref(getDefaultTitle('evening', 'theory'))
const startDate = ref(props.defaults.start_date || '')
const endDate = ref(props.defaults.end_date || '')
const excludedDates = ref([])
const useKurdishDigits = ref(true)

// Selected Grades (default: all grades with subjects in active shift)
const selectedGradeIds = ref(
  props.grades
    .filter((g) => (g.shift || 'evening') === 'evening' && g.subjects && g.subjects.length > 0)
    .map((g) => g.id)
)
const excludedSubjectIds = ref([])

// Pairs: [{ grade_id, subject_a_id, subject_b_id }]
const pairs = ref([])
const pairTarget = ref('stage_all_1') // 'stage_all_<rank>' or grade_id
const pairSubjectA = ref('')
const pairSubjectB = ref('')
const applyPairToSiblings = ref(true)
const selectedSiblingIds = ref([])

// Sync Rules
const syncSameTeacherSameSubject = ref(true)
const syncStageOneCommon = ref(true)
const syncSameTeacherAll = ref(false)
const avoidTeacherOtherTimeSlot = ref(true)
const avoidTeacherSameSlot = ref(false)
const maxLabsPerSlot = ref(0)

// Practical Grid Settings (matching عەمەلی وەرزی یەکەم.docx)
const getDefaultPracticalTimeSlots = (shift = activeShift.value) =>
  shift === 'morning'
    ? [...(props.defaults.practical_time_slots_morning || ['9:00', '10:30'])]
    : [...(props.defaults.practical_time_slots_evening || ['3:00', '4:30'])]

const practicalTimeSlots = ref(getDefaultPracticalTimeSlots('evening'))
const practicalLabs = ref([
  ...(props.defaults.practical_labs || ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6']),
])
const maxGroupsPerTeacherSlot = ref(2)
const newPracticalTimeSlot = ref('')
const newPracticalLab = ref('')

const addPracticalTimeSlot = () => {
  const v = newPracticalTimeSlot.value.trim()
  if (!v) return
  if (!practicalTimeSlots.value.includes(v)) {
    practicalTimeSlots.value.push(v)
  }
  newPracticalTimeSlot.value = ''
}

const removePracticalTimeSlot = (idx) => {
  if (practicalTimeSlots.value.length <= 1) {
    toast.warning('لانیکەم یەک کاتی تاقیکردنەوە پێویستە')
    return
  }
  practicalTimeSlots.value.splice(idx, 1)
}

const addPracticalLab = () => {
  const v = newPracticalLab.value.trim()
  if (!v) return
  if (!practicalLabs.value.includes(v)) {
    practicalLabs.value.push(v)
  }
  newPracticalLab.value = ''
}

const removePracticalLab = (idx) => {
  if (practicalLabs.value.length <= 1) {
    toast.warning('لانیکەم یەک تاقیگە پێویستە')
    return
  }
  const removed = practicalLabs.value[idx]
  practicalLabs.value.splice(idx, 1)
  if (removed) {
    labRuleSelectedLabs.value = labRuleSelectedLabs.value.filter((l) => l !== removed)
    practicalLabRules.value = practicalLabRules.value
      .map((r) => ({ ...r, labs: (r.labs || []).filter((l) => l !== removed) }))
      .filter((r) => r.labs.length > 0)
  }
}

// Practical Subject <-> Lab Rules:
// [{ id, scope: 'all'|'grade', grade_id, subject_id, subject_name, labs: string[], exclusive_lab: bool, prefer_assigned_labs: bool }]
const practicalLabRules = ref([])
const labRuleScope = ref('all')
const labRuleSubjectKey = ref('')
const labRuleSelectedLabs = ref([])
const labRuleExclusive = ref(false)
const labRulePreferAssigned = ref(true)

const hasPracticalLabRuleForSubject = (scope, gradeId, subjectId, subjectName) => {
  const norm = normalizeSubjectName(subjectName)
  return practicalLabRules.value.some((r) => {
    const rNorm = normalizeSubjectName(r.subject_name)
    if (r.scope === 'all') {
      return rNorm === norm
    }
    if (scope === 'grade' && r.scope === 'grade' && Number(r.grade_id) === Number(gradeId)) {
      if (r.subject_id != null && subjectId != null) {
        return Number(r.subject_id) === Number(subjectId)
      }
      return rNorm === norm
    }
    return false
  })
}

const labRuleAvailableSubjects = computed(() => {
  if (labRuleScope.value === 'all') {
    const map = new Map()
    const activeGrades = shiftGrades.value.filter((g) => selectedGradeIds.value.includes(g.id))
    for (const g of activeGrades) {
      for (const s of getEligibleSubjectsForType(g, 'practical')) {
        if (excludedSubjectIds.value.includes(s.id)) continue
        if (hasPracticalLabRuleForSubject('all', null, null, s.name)) continue
        const normKey = normalizeSubjectName(s.name)
        if (!map.has(normKey)) {
          map.set(normKey, { key: normKey, id: null, name: s.name })
        }
      }
    }
    return Array.from(map.values()).sort((a, b) => a.name.localeCompare(b.name))
  }

  const grade = props.grades.find((g) => String(g.id) === String(labRuleScope.value))
  if (!grade) return []
  return getEligibleSubjectsForType(grade, 'practical')
    .filter((s) => !excludedSubjectIds.value.includes(s.id))
    .filter((s) => !hasPracticalLabRuleForSubject('grade', grade.id, s.id, s.name))
    .map((s) => ({ key: String(s.id), id: s.id, name: s.name }))
})

watch(labRuleScope, () => {
  labRuleSubjectKey.value = ''
})

const toggleLabRuleDraftLab = (lab) => {
  const idx = labRuleSelectedLabs.value.indexOf(lab)
  if (idx > -1) {
    labRuleSelectedLabs.value.splice(idx, 1)
  } else {
    labRuleSelectedLabs.value.push(lab)
  }
}

const addPracticalLabRule = () => {
  if (!labRuleSubjectKey.value) {
    toast.warning('تکایە وانەکە هەڵبژێرە')
    return
  }
  if (labRuleSelectedLabs.value.length === 0) {
    toast.warning('تکایە لانیکەم یەک تاقیگە یان هۆڵ هەڵبژێرە')
    return
  }
  if (!labRuleExclusive.value && !labRulePreferAssigned.value) {
    toast.warning('تکایە لانیکەم یەکێک لە مەرجەکان چالاک بکە')
    return
  }

  const isAll = labRuleScope.value === 'all'
  const selectedSub = labRuleAvailableSubjects.value.find((s) => String(s.key) === String(labRuleSubjectKey.value))
  if (!selectedSub) {
    toast.warning('تکایە وانەکە هەڵبژێرە')
    return
  }

  practicalLabRules.value.push({
    id: `plabrule-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    scope: isAll ? 'all' : 'grade',
    grade_id: isAll ? null : Number(labRuleScope.value),
    subject_id: isAll ? null : selectedSub.id,
    subject_name: selectedSub.name,
    labs: [...labRuleSelectedLabs.value],
    exclusive_lab: labRuleExclusive.value,
    prefer_assigned_labs: labRulePreferAssigned.value,
  })

  labRuleSubjectKey.value = ''
  labRuleSelectedLabs.value = []
  toast.success('یاسای تاقیگە/هۆڵ بۆ وانەکە زیادکرا')
}

const removePracticalLabRule = (idx) => {
  practicalLabRules.value.splice(idx, 1)
}

const describeLabRuleScope = (rule) => {
  if (rule.scope === 'grade' && rule.grade_id) {
    const g = props.grades.find((x) => x.id === rule.grade_id)
    return formatGradeLabel(g) || `قۆناغی #${rule.grade_id}`
  }
  return 'هەموو قۆناغ و بەشەکان'
}

// Per-grade practical groups override: { [gradeId]: ['A', 'B', 'C', 'D'] }
const buildDefaultPracticalGradeGroups = () => {
  const map = {}
  for (const g of props.grades) {
    map[String(g.id)] = Array.isArray(g.groups) && g.groups.length > 0 ? [...g.groups] : ['A']
  }
  return map
}

const practicalGradeGroups = ref(buildDefaultPracticalGradeGroups())
const newGroupInputByGrade = ref({})
const PRACTICAL_GROUP_PRESETS = [
  { label: 'A', groups: ['A'] },
  { label: 'A-B', groups: ['A', 'B'] },
  { label: 'A-C', groups: ['A', 'B', 'C'] },
  { label: 'A-D', groups: ['A', 'B', 'C', 'D'] },
  { label: 'A-E', groups: ['A', 'B', 'C', 'D', 'E'] },
  { label: 'A-F', groups: ['A', 'B', 'C', 'D', 'E', 'F'] },
]

const getPracticalGroupsForGrade = (gradeId) => {
  const key = String(gradeId)
  if (!practicalGradeGroups.value[key] || !practicalGradeGroups.value[key].length) {
    const g = props.grades.find((x) => String(x.id) === key)
    practicalGradeGroups.value[key] = Array.isArray(g?.groups) && g.groups.length > 0 ? [...g.groups] : ['A']
  }
  return practicalGradeGroups.value[key]
}

const setPracticalGradeGroupPreset = (gradeId, groupsArr) => {
  practicalGradeGroups.value = {
    ...practicalGradeGroups.value,
    [String(gradeId)]: [...groupsArr],
  }
}

const addPracticalGroupToGrade = (gradeId) => {
  const key = String(gradeId)
  const raw = (newGroupInputByGrade.value[key] || '').trim()
  if (!raw) return
  const current = [...getPracticalGroupsForGrade(gradeId)]
  if (!current.includes(raw)) {
    current.push(raw)
    practicalGradeGroups.value = {
      ...practicalGradeGroups.value,
      [key]: current,
    }
  }
  newGroupInputByGrade.value[key] = ''
}

const removePracticalGroupFromGrade = (gradeId, grpIdx) => {
  const key = String(gradeId)
  const current = [...getPracticalGroupsForGrade(gradeId)]
  if (current.length <= 1) {
    toast.warning('هەر قۆناغێک دەبێت لانیکەم یەک گرووپی هەبێت')
    return
  }
  current.splice(grpIdx, 1)
  practicalGradeGroups.value = {
    ...practicalGradeGroups.value,
    [key]: current,
  }
}

// Practical Synced Group Exams:
// [{ id, label, same_time: true, items: [{ col_key, grade_id, subject_id, subject_name }] }]
const practicalSyncGroups = ref([])
const syncDraftGradeId = ref('')
const syncDraftSubjectId = ref('')
const syncDraftGroups = ref([])
const syncDraftBundleItems = ref([]) // [{ col_key, grade_id, subject_id, subject_name }]
const syncSameTime = ref(true)

const formatPracticalColLabel = (grade, grp) => {
  const dept = grade.department_short || grade.department_kurdish || ''
  const groups = getPracticalGroupsForGrade(grade.id)
  if (groups.length === 1 && dept) {
    return `${grade.stage_title} (${dept})`
  }
  return dept ? `${grade.stage_title} (${dept}) — ${grp}` : `${grade.stage_title} — ${grp}`
}

const syncDraftGradeObj = computed(() =>
  shiftGrades.value.find(
    (g) => selectedGradeIds.value.includes(g.id) && String(g.id) === String(syncDraftGradeId.value)
  ) || null
)

const syncedColSubjectKeySet = computed(() => {
  const set = new Set()
  for (const rule of practicalSyncGroups.value) {
    if (Array.isArray(rule.items) && rule.items.length) {
      for (const it of rule.items) {
        set.add(`${it.col_key}|${it.subject_id}`)
      }
    } else if (Array.isArray(rule.col_keys) && rule.subject_name) {
      const norm = normalizeSubjectName(rule.subject_name)
      for (const ck of rule.col_keys) {
        set.add(`${ck}|name:${norm}`)
      }
    }
  }
  for (const it of syncDraftBundleItems.value) {
    set.add(`${it.col_key}|${it.subject_id}`)
  }
  return set
})

const isPracticalColSubjectSynced = (gradeId, grp, sub) => {
  const ck = `${gradeId}_${grp}`
  return (
    syncedColSubjectKeySet.value.has(`${ck}|${sub.id}`) ||
    syncedColSubjectKeySet.value.has(`${ck}|name:${normalizeSubjectName(sub.name)}`)
  )
}

const syncDraftGradeSubjects = computed(() => {
  const g = syncDraftGradeObj.value
  if (!g) return []
  const grps = getPracticalGroupsForGrade(g.id)
  return getEligibleSubjectsForType(g, 'practical').filter((s) => {
    if (excludedSubjectIds.value.includes(s.id)) return false
    // Hide subject from select box once all of this grade's groups for it are already synced
    return grps.some((grp) => !isPracticalColSubjectSynced(g.id, grp, s))
  })
})

const syncDraftGradeGroups = computed(() => {
  const g = syncDraftGradeObj.value
  if (!g) return []
  const allGrps = getPracticalGroupsForGrade(g.id)
  const selectedSub = getEligibleSubjectsForType(g, 'practical').find(
    (s) => String(s.id) === String(syncDraftSubjectId.value)
  )
  if (!selectedSub) return allGrps
  return allGrps.filter((grp) => !isPracticalColSubjectSynced(g.id, grp, selectedSub))
})

watch(syncDraftGradeId, () => {
  const subs = syncDraftGradeSubjects.value
  syncDraftSubjectId.value = subs.length === 1 ? String(subs[0].id) : ''
  const grps = syncDraftGradeGroups.value
  // Auto-select single group (e.g. Cyber / AI), otherwise let user pick A, B, etc.
  syncDraftGroups.value = grps.length === 1 ? [...grps] : []
})

watch(syncDraftGradeSubjects, (subs) => {
  if (syncDraftSubjectId.value && !subs.some((s) => String(s.id) === String(syncDraftSubjectId.value))) {
    syncDraftSubjectId.value = ''
  }
})

watch(syncDraftGradeGroups, (grps) => {
  syncDraftGroups.value = syncDraftGroups.value.filter((g) => grps.includes(g))
  if (grps.length === 1 && syncDraftSubjectId.value) {
    syncDraftGroups.value = [...grps]
  }
})

const toggleSyncDraftGroup = (grp) => {
  const idx = syncDraftGroups.value.indexOf(grp)
  if (idx > -1) {
    syncDraftGroups.value.splice(idx, 1)
  } else {
    syncDraftGroups.value.push(grp)
  }
}

const selectAllSyncDraftGroups = () => {
  syncDraftGroups.value = [...syncDraftGradeGroups.value]
}

const addItemsToSyncDraftBundle = () => {
  const grade = syncDraftGradeObj.value
  if (!grade) {
    toast.warning('تکایە قۆناغ و بەشێک هەڵبژێرە')
    return
  }
  const sub = syncDraftGradeSubjects.value.find((s) => String(s.id) === String(syncDraftSubjectId.value))
  if (!sub) {
    toast.warning('تکایە وانەیەکی پراکتیکی هەڵبژێرە')
    return
  }
  const chosenGroups = syncDraftGroups.value.length > 0
    ? syncDraftGroups.value
    : (syncDraftGradeGroups.value.length === 1 ? syncDraftGradeGroups.value : [])
  if (chosenGroups.length === 0) {
    toast.warning('تکایە لانیکەم یەک گرووپ هەڵبژێرە')
    return
  }

  let addedCount = 0
  for (const grp of chosenGroups) {
    const colKey = `${grade.id}_${grp}`
    const existingIdx = syncDraftBundleItems.value.findIndex((it) => it.col_key === colKey)
    const entry = {
      col_key: colKey,
      grade_id: grade.id,
      subject_id: sub.id,
      subject_name: sub.name,
    }
    if (existingIdx > -1) {
      syncDraftBundleItems.value[existingIdx] = entry
    } else {
      syncDraftBundleItems.value.push(entry)
    }
    addedCount++
  }

  if (addedCount > 0) {
    syncDraftGroups.value = syncDraftGradeGroups.value.length === 1 ? [...syncDraftGradeGroups.value] : []
  }
}

const removeSyncDraftBundleItem = (idx) => {
  syncDraftBundleItems.value.splice(idx, 1)
}

const savePracticalSyncBundle = () => {
  if (syncDraftBundleItems.value.length < 2) {
    toast.warning('تکایە لانیکەم ٢ گرووپ/تاقیکردنەوە بخەرە ناو کۆمەڵەکە بۆ پێکەوەبەستن')
    return
  }
  const uniqueNames = [...new Set(syncDraftBundleItems.value.map((it) => it.subject_name))]
  practicalSyncGroups.value.push({
    id: `psync-${Date.now()}-${Math.random().toString(36).slice(2, 6)}`,
    label: uniqueNames.join(' + '),
    same_time: syncSameTime.value,
    items: syncDraftBundleItems.value.map((it) => ({ ...it })),
  })
  syncDraftBundleItems.value = []
  toast.success('پێکەوەبەستنی تاقیکردنەوەکان تۆمارکرا')
}

const removePracticalSyncGroup = (idx) => {
  practicalSyncGroups.value.splice(idx, 1)
}

const getPracticalColLabelByKey = (colKey) => {
  const [gIdStr, ...grpParts] = String(colKey).split('_')
  const grp = grpParts.join('_')
  const grade = props.grades.find((g) => String(g.id) === gIdStr)
  return grade ? formatPracticalColLabel(grade, grp) : colKey
}

// Subject Day Placement Rules: [{ id, scope: 'all'|'grade', grade_id, subject_id, subject_name, rule_type: 'avoid_start'|'prefer_start'|'prefer_end', days_count }]
const subjectRules = ref([])
const ruleScope = ref('all') // 'all' or grade_id
const ruleSubjectKey = ref('')
const ruleType = ref('avoid_start')
const ruleDaysCount = ref(2)

// Notes
const notes = ref([...(props.defaults.notes || [])])
const timeNotes = ref([])

// Time Groups & Background Colors
const TIME_COLOR_PRESETS = [
  { name: 'شینی کاڵ', bg_color: '#e0f2fe', header_bg: '#bae6fd', header_text: '#0c4a6e' },
  { name: 'سەوزی کاڵ', bg_color: '#dcfce7', header_bg: '#bbf7d0', header_text: '#14532d' },
  { name: 'زەردی کاڵ', bg_color: '#fef9c3', header_bg: '#fef08a', header_text: '#713f12' },
  { name: 'مۆری کاڵ', bg_color: '#f3e8ff', header_bg: '#e9d5ff', header_text: '#581c87' },
  { name: 'پرتەقاڵی کاڵ', bg_color: '#ffedd5', header_bg: '#fed7aa', header_text: '#7c2d12' },
  { name: 'پەمەیی کاڵ', bg_color: '#fce7f3', header_bg: '#fbcfe8', header_text: '#831843' },
  { name: 'بێ ڕەنگ', bg_color: '', header_bg: '', header_text: '' },
]

const buildRoomTimeGroups = (shift, type = examType.value) => {
  const gradesInShift = props.grades.filter(
    (g) => (g.shift || 'evening') === shift && getEligibleSubjectsForType(g, type).length > 0
  )
  const validGradeIdSet = new Set(gradesInShift.map((g) => Number(g.id)))
  const roomSlots = (props.roomSummary?.time_slots || []).filter(
    (slot) => (slot.shift || 'evening') === shift
  )
  if (!roomSlots.length) return []

  const groups = []
  roomSlots.forEach((slot, idx) => {
    const matchedGradeIds = (slot.grade_ids || [])
      .map(Number)
      .filter((id) => validGradeIdSet.has(id))
    if (!matchedGradeIds.length) return
    const preset = TIME_COLOR_PRESETS[groups.length % (TIME_COLOR_PRESETS.length - 1)]
    groups.push({
      id: `tg-${idx + 1}`,
      time: slot.display_time || (shift === 'morning' ? '٩:٠٠' : '٣:٠٠'),
      raw_time: slot.raw_time || '',
      room_count: slot.room_count || 0,
      student_count: slot.student_count || 0,
      from_rooms: true,
      ...preset,
      grade_ids: matchedGradeIds,
    })
  })
  return groups
}

const buildDefaultTimeGroups = (shift, type = examType.value) => {
  const fromRooms = buildRoomTimeGroups(shift, type)
  if (fromRooms.length > 0) {
    return fromRooms
  }

  const gradesInShift = props.grades.filter(
    (g) => (g.shift || 'evening') === shift && getEligibleSubjectsForType(g, type).length > 0
  )
  const group1Ids = gradesInShift.filter((g) => g.stage_rank === 1 || g.stage_rank === 4).map((g) => g.id)
  const group2Ids = gradesInShift.filter((g) => g.stage_rank !== 1 && g.stage_rank !== 4).map((g) => g.id)

  if (shift === 'morning') {
    const groups = [
      {
        id: 'tg-1',
        time: '٩:٠٠',
        ...TIME_COLOR_PRESETS[0],
        grade_ids: group1Ids,
      },
    ]
    if (group2Ids.length > 0) {
      groups.push({
        id: 'tg-2',
        time: '١٠:٣٠',
        ...TIME_COLOR_PRESETS[1],
        grade_ids: group2Ids,
      })
    }
    return groups
  }

  const groups = [
    {
      id: 'tg-1',
      time: '٣:٠٠',
      ...TIME_COLOR_PRESETS[0],
      grade_ids: group1Ids,
    },
  ]
  if (group2Ids.length > 0) {
    groups.push({
      id: 'tg-2',
      time: '٤:١٥',
      ...TIME_COLOR_PRESETS[1],
      grade_ids: group2Ids,
    })
  }
  return groups
}

const timeGroups = ref(buildDefaultTimeGroups('evening'))

// Generated Output
const scheduleData = ref(null)
const warnings = ref([])
const stats = ref(null)

// Proctoring (چاودێری مامۆستایان) State
const proctoringData = ref(null)
const proctoringWarnings = ref([])
const proctoringStats = ref(null)
const isGeneratingProctoring = ref(false)
const showProctoringConfig = ref(true)
const showFairnessReport = ref(false)
const activeProctoringSlotIdx = ref(0)
const proctoringSectorsCount = ref(props.roomSummary?.sectors_count || 10)
const proctoringProctorsPerSector = ref(1)
const proctoringAddHonorific = ref(true)
const proctoringAvoidCommittee = ref(true)
const proctoringAvoidSameDayOtherSlot = ref(true)
const proctoringAllowOtherSlotOnExamDay = ref(true)
const committeeTeacherIds = ref([])
const excludedTeacherIds = ref([])
const teacherSearchQuery = ref('')
const proctoringNotes = ref([...(props.defaults.proctoring_notes || [])])
const proctoringSectorNames = ref({ ...(props.roomSummary?.sector_names || {}) })
const proctoringSectorExcludedGrades = ref({}) // { [slotId]: { [sectorNum]: number[] } }
const proctoringSectorIncludedGrades = ref({}) // { [slotId]: { [sectorNum]: number[] } } — manual force-ON overrides when room count is 0
const showSectorNamesEditor = ref(false)
const showSectorGradesEditor = ref(false)
const activeSectorGradesSlotId = ref('')
const hoveredProctorTeacherId = ref(null)
const selectedProctorCell = ref(null) // { tableIdx, sectorNum, date }

// ===== Revert / Unsaved-changes tracking =====
// Deep-clone snapshot of everything that edits can change, captured on
// generate / load / save. "Revert" restores this snapshot.
const savedSnapshot = ref(null)
const cloneDeep = (v) => (v === undefined ? undefined : JSON.parse(JSON.stringify(v)))
// Build the comparable state object from the current reactive values
const buildStateSnapshot = () => ({
  examType: examType.value,
  instituteName: instituteName.value,
  title: title.value,
  startDate: startDate.value,
  endDate: endDate.value,
  activeShift: activeShift.value,
  excludedDates: excludedDates.value,
  useKurdishDigits: useKurdishDigits.value,
  selectedGradeIds: selectedGradeIds.value,
  excludedSubjectIds: excludedSubjectIds.value,
  pairs: pairs.value,
  syncSameTeacherSameSubject: syncSameTeacherSameSubject.value,
  syncStageOneCommon: syncStageOneCommon.value,
  syncSameTeacherAll: syncSameTeacherAll.value,
  avoidTeacherOtherTimeSlot: avoidTeacherOtherTimeSlot.value,
  avoidTeacherSameSlot: avoidTeacherSameSlot.value,
  maxLabsPerSlot: maxLabsPerSlot.value,
  practicalTimeSlots: practicalTimeSlots.value,
  practicalLabs: practicalLabs.value,
  maxGroupsPerTeacherSlot: maxGroupsPerTeacherSlot.value,
  practicalGradeGroups: practicalGradeGroups.value,
  practicalSyncGroups: practicalSyncGroups.value,
  practicalLabRules: practicalLabRules.value,
  subjectRules: subjectRules.value,
  notes: notes.value,
  timeNotes: timeNotes.value,
  timeGroups: timeGroups.value,
  scheduleData: scheduleData.value,
  proctoringData: proctoringData.value,
  proctoringSectorsCount: proctoringSectorsCount.value,
  proctoringProctorsPerSector: proctoringProctorsPerSector.value,
  proctoringAddHonorific: proctoringAddHonorific.value,
  proctoringAvoidCommittee: proctoringAvoidCommittee.value,
  proctoringAvoidSameDayOtherSlot: proctoringAvoidSameDayOtherSlot.value,
  proctoringAllowOtherSlotOnExamDay: proctoringAllowOtherSlotOnExamDay.value,
  committeeTeacherIds: committeeTeacherIds.value,
  excludedTeacherIds: excludedTeacherIds.value,
  proctoringNotes: proctoringNotes.value,
  proctoringSectorNames: proctoringSectorNames.value,
  proctoringSectorExcludedGrades: proctoringSectorExcludedGrades.value,
  proctoringSectorIncludedGrades: proctoringSectorIncludedGrades.value,
})
// Capture the baseline AFTER watchers have settled (they mutate scheduleData /
// proctoringData on the next tick), so no-change state compares equal.
const captureSnapshot = () => {
  nextTick(() => {
    nextTick(() => {
      savedSnapshot.value = cloneDeep(buildStateSnapshot())
    })
  })
}

// Current state (same shape as snapshot) used for dirty detection
const currentSnapshot = computed(() => JSON.stringify(buildStateSnapshot()))

const hasUnsavedChanges = computed(() => {
  if (!savedSnapshot.value) return false
  return currentSnapshot.value !== JSON.stringify(savedSnapshot.value)
})

const canSaveSchedule = computed(() => {
  if (!scheduleData.value) return false
  return !activeScheduleId.value || hasUnsavedChanges.value
})

// Revert all edits back to the last snapshot (generate / load / save)
const revertChanges = () => {
  const s = savedSnapshot.value
  if (!s) return
  examType.value = s.examType || 'theory'
  instituteName.value = s.instituteName
  title.value = s.title
  startDate.value = s.startDate
  endDate.value = s.endDate
  activeShift.value = s.activeShift
  excludedDates.value = cloneDeep(s.excludedDates)
  useKurdishDigits.value = s.useKurdishDigits
  selectedGradeIds.value = cloneDeep(s.selectedGradeIds)
  excludedSubjectIds.value = cloneDeep(s.excludedSubjectIds)
  pairs.value = cloneDeep(s.pairs)
  syncSameTeacherSameSubject.value = s.syncSameTeacherSameSubject
  syncStageOneCommon.value = s.syncStageOneCommon
  syncSameTeacherAll.value = s.syncSameTeacherAll
  avoidTeacherOtherTimeSlot.value = s.avoidTeacherOtherTimeSlot
  avoidTeacherSameSlot.value = s.avoidTeacherSameSlot ?? false
  maxLabsPerSlot.value = s.maxLabsPerSlot ?? 0
  practicalTimeSlots.value = cloneDeep(s.practicalTimeSlots || getDefaultPracticalTimeSlots(s.activeShift))
  practicalLabs.value = cloneDeep(s.practicalLabs || ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6'])
  maxGroupsPerTeacherSlot.value = s.maxGroupsPerTeacherSlot ?? 2
  practicalGradeGroups.value = cloneDeep(s.practicalGradeGroups || buildDefaultPracticalGradeGroups())
  practicalSyncGroups.value = cloneDeep(s.practicalSyncGroups || [])
  practicalLabRules.value = cloneDeep(s.practicalLabRules || [])
  subjectRules.value = cloneDeep(s.subjectRules)
  notes.value = cloneDeep(s.notes)
  timeNotes.value = cloneDeep(s.timeNotes)
  timeGroups.value = cloneDeep(s.timeGroups)
  scheduleData.value = cloneDeep(s.scheduleData)
  proctoringData.value = cloneDeep(s.proctoringData)
  proctoringSectorsCount.value = s.proctoringSectorsCount
  proctoringProctorsPerSector.value = s.proctoringProctorsPerSector
  proctoringAddHonorific.value = s.proctoringAddHonorific
  proctoringAvoidCommittee.value = s.proctoringAvoidCommittee
  proctoringAvoidSameDayOtherSlot.value = s.proctoringAvoidSameDayOtherSlot
  proctoringAllowOtherSlotOnExamDay.value = s.proctoringAllowOtherSlotOnExamDay
  committeeTeacherIds.value = cloneDeep(s.committeeTeacherIds)
  excludedTeacherIds.value = cloneDeep(s.excludedTeacherIds)
  proctoringNotes.value = cloneDeep(s.proctoringNotes)
  proctoringSectorNames.value = cloneDeep(s.proctoringSectorNames)
  proctoringSectorExcludedGrades.value = cloneDeep(s.proctoringSectorExcludedGrades)
  proctoringSectorIncludedGrades.value = cloneDeep(s.proctoringSectorIncludedGrades)
  selectedCells.value = []
  toast.info('گۆڕانکارییەکان گەڕێندرایەوە بۆ دۆخی پاشەکەوتکراو')
}

// Helpers
const KURDISH_DAYS = ['١ شەممە', '٢ شەممە', '٣ شەممە', '٤ شەممە', '٥ شەممە', 'هەینی', 'شەممە']

const toKurdishDigits = (str) => {
  if (!useKurdishDigits.value) return String(str)
  const map = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩']
  return String(str).replace(/\d/g, (d) => map[d])
}

// Isolate a name so its direction (LTR/RTL) never reorders the surrounding RTL sentence
const bidiName = (name) => `\u2066${name}\u2069`

// Compute all dates in range (excluding Fridays) for live preview & holiday toggle
const calendarDaysInRange = computed(() => {
  if (!startDate.value || !endDate.value) return []
  const start = new Date(startDate.value + 'T00:00:00')
  const end = new Date(endDate.value + 'T00:00:00')
  if (isNaN(start.getTime()) || isNaN(end.getTime()) || end < start) return []

  const result = []
  const curr = new Date(start)
  let safety = 0
  while (curr <= end && safety < 90) {
    safety++
    const dow = curr.getDay()
    const iso = `${curr.getFullYear()}-${String(curr.getMonth() + 1).padStart(2, '0')}-${String(curr.getDate()).padStart(2, '0')}`
    const formatted = `${String(curr.getDate()).padStart(2, '0')}/${String(curr.getMonth() + 1).padStart(2, '0')}/${curr.getFullYear()}`
    if (dow !== 5) {
      // Skip Friday
      result.push({
        iso,
        dayName: KURDISH_DAYS[dow],
        formatted: toKurdishDigits(formatted),
        excluded: excludedDates.value.includes(iso),
      })
    }
    curr.setDate(curr.getDate() + 1)
  }
  return result
})

const validExamDaysCount = computed(() => calendarDaysInRange.value.filter((d) => !d.excluded).length)

const toggleExcludedDate = (iso) => {
  const idx = excludedDates.value.indexOf(iso)
  if (idx > -1) {
    excludedDates.value.splice(idx, 1)
  } else {
    excludedDates.value.push(iso)
  }
}

const restoreAllDates = () => {
  excludedDates.value = []
}

// Keep excludedDates clean when date range changes
watch([startDate, endDate], () => {
  const validIsos = new Set(calendarDaysInRange.value.map((d) => d.iso))
  excludedDates.value = excludedDates.value.filter((d) => validIsos.has(d))
})

// Grade helpers (scoped to activeShift)
const stageOneGrades = computed(() =>
  shiftGrades.value.filter((g) => g.stage_rank === 1 && selectedGradeIds.value.includes(g.id))
)

const selectedGradesList = computed(() =>
  shiftGrades.value.filter((g) => selectedGradeIds.value.includes(g.id))
)

const inspectedGrade = computed(() =>
  shiftGrades.value.find((g) => g.id === activeGradeInspectId.value) || shiftGrades.value[0] || null
)

const resetWorkspaceForMode = (shift, type, resetRuleDefaults = false) => {
  activeScheduleId.value = null
  scheduleData.value = null
  proctoringData.value = null
  proctoringWarnings.value = []
  proctoringStats.value = null
  warnings.value = []
  stats.value = null
  pairs.value = []
  subjectRules.value = []
  excludedSubjectIds.value = []
  selectedCells.value = []
  showConfigPanel.value = true
  activeTab.value = 'dates'
  savedSnapshot.value = null

  const matchingGrades = props.grades.filter((g) => (g.shift || 'evening') === shift)
  const eligibleGrades = matchingGrades.filter((g) => getEligibleSubjectsForType(g, type).length > 0)
  selectedGradeIds.value = eligibleGrades.map((g) => g.id)
  activeGradeInspectId.value = eligibleGrades[0]?.id ?? matchingGrades[0]?.id ?? null

  const firstMultiStage = [1, 2, 3, 4, 5].find(
    (rank) => eligibleGrades.filter((g) => g.stage_rank === rank).length > 1
  )
  pairTarget.value = firstMultiStage ? `stage_all_${firstMultiStage}` : (selectedGradeIds.value[0] ?? '')
  pairSubjectA.value = ''
  pairSubjectB.value = ''

  if (resetRuleDefaults) {
    if (type === 'practical') {
      avoidTeacherSameSlot.value = true
      syncSameTeacherSameSubject.value = false
      syncStageOneCommon.value = false
      syncSameTeacherAll.value = false
      avoidTeacherOtherTimeSlot.value = true
    } else {
      avoidTeacherSameSlot.value = false
      syncSameTeacherSameSubject.value = true
      syncStageOneCommon.value = true
      syncSameTeacherAll.value = false
      avoidTeacherOtherTimeSlot.value = true
    }
    maxLabsPerSlot.value = 0
  }

  title.value = getDefaultTitle(shift, type)
  notes.value = getDefaultNotes(type)
  timeGroups.value = buildDefaultTimeGroups(shift, type)
  practicalTimeSlots.value = getDefaultPracticalTimeSlots(shift)
  if (!practicalLabs.value.length) {
    practicalLabs.value = [...(props.defaults.practical_labs || ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6'])]
  }
  practicalGradeGroups.value = buildDefaultPracticalGradeGroups()
  practicalSyncGroups.value = []
  practicalLabRules.value = []
  labRuleSubjectKey.value = ''
  labRuleSelectedLabs.value = []
  syncDraftGradeId.value = ''
  syncDraftSubjectId.value = ''
  syncDraftGroups.value = []
  syncDraftBundleItems.value = []
  timeNotes.value = []
}

const switchExamType = (type) => {
  if (examType.value === type) return
  examType.value = type
  resetWorkspaceForMode(activeShift.value, type, true)
}

const switchShift = (shift) => {
  if (activeShift.value === shift) return
  activeShift.value = shift
  resetWorkspaceForMode(shift, examType.value, false)
}

const toggleGradeSelection = (gradeId) => {
  const grade = props.grades.find((g) => g.id === gradeId)
  if (isPracticalMode.value && grade && getEligibleSubjects(grade).length === 0) {
    toast.warning('ئەم قۆناغە هیچ وانەیەکی پراکتیکی نییە')
    return
  }
  const idx = selectedGradeIds.value.indexOf(gradeId)
  if (idx > -1) {
    selectedGradeIds.value.splice(idx, 1)
  } else {
    selectedGradeIds.value.push(gradeId)
  }
}

const toggleSubjectExclusion = (subjectId) => {
  const idx = excludedSubjectIds.value.indexOf(subjectId)
  if (idx > -1) {
    excludedSubjectIds.value.splice(idx, 1)
  } else {
    excludedSubjectIds.value.push(subjectId)
  }
}

const getGradeExamUnitsCount = (grade) => {
  const includedSubs = getEligibleSubjects(grade).filter((s) => !excludedSubjectIds.value.includes(s.id))
  const gradePairs = pairs.value.filter(
    (p) =>
      p.grade_id === grade.id &&
      includedSubs.some((s) => s.id === p.subject_a_id) &&
      includedSubs.some((s) => s.id === p.subject_b_id)
  )
  return Math.max(0, includedSubs.length - gradePairs.length)
}

const maxExamUnitsNeeded = computed(() => {
  let max = 0
  for (const g of selectedGradesList.value) {
    max = Math.max(max, getGradeExamUnitsCount(g))
  }
  return max
})

const formatGradeLabel = (grade) => {
  if (!grade) return ''
  const dept = grade.department_short || grade.department_kurdish
  return dept ? `${grade.stage_title} - ${dept}` : grade.stage_title
}

// Pairing UI helpers
const normalizeSubjectName = (name) => {
  return String(name || '')
    .trim()
    .toLowerCase()
    .replace(/ي/g, 'ی')
    .replace(/ك/g, 'ک')
    .replace(/ە/g, 'ه')
    .replace(/ة/g, 'ه')
    .replace(/\s+/g, ' ')
}

const multiDepartmentStages = computed(() => {
  const map = new Map()
  for (const g of selectedGradesList.value) {
    const rank = g.stage_rank
    if (!map.has(rank)) {
      map.set(rank, { rank, title: g.stage_title, grades: [] })
    }
    map.get(rank).grades.push(g)
  }
  return Array.from(map.values()).filter((s) => s.grades.length > 1)
})

const isStageAllTarget = computed(() => String(pairTarget.value || '').startsWith('stage_all_'))

const targetStageAllRank = computed(() => {
  if (!isStageAllTarget.value) return null
  return Number(String(pairTarget.value).replace('stage_all_', ''))
})

const selectedPairGrade = computed(() => {
  if (isStageAllTarget.value || !pairTarget.value) return null
  return selectedGradesList.value.find((g) => g.id === Number(pairTarget.value)) || null
})

const siblingGradesInSameStage = computed(() => {
  if (!selectedPairGrade.value) return []
  return selectedGradesList.value.filter(
    (g) => g.id !== selectedPairGrade.value.id && g.stage_rank === selectedPairGrade.value.stage_rank
  )
})

const findSubjectByNormalizedName = (grade, normName) => {
  return getEligibleSubjects(grade).find(
    (s) => !excludedSubjectIds.value.includes(s.id) && normalizeSubjectName(s.name) === normName
  )
}

const isSubjectUsedInPair = (gradeId, subjectId) => {
  return pairs.value.some(
    (p) => p.grade_id === gradeId && (p.subject_a_id === subjectId || p.subject_b_id === subjectId)
  )
}

const siblingMatchStatus = (siblingGrade) => {
  if (!selectedPairGrade.value || !pairSubjectA.value || !pairSubjectB.value) {
    return { ready: false, matched: null, reason: '' }
  }
  const subA = (selectedPairGrade.value.subjects || []).find((s) => s.id === Number(pairSubjectA.value))
  const subB = (selectedPairGrade.value.subjects || []).find((s) => s.id === Number(pairSubjectB.value))
  if (!subA || !subB) return { ready: false, matched: null, reason: '' }

  const sibA = findSubjectByNormalizedName(siblingGrade, normalizeSubjectName(subA.name))
  const sibB = findSubjectByNormalizedName(siblingGrade, normalizeSubjectName(subB.name))
  if (!sibA || !sibB) {
    return { ready: true, matched: false, reason: 'هەردوو وانەکە تێیدا نین' }
  }
  if (isSubjectUsedInPair(siblingGrade.id, sibA.id) || isSubjectUsedInPair(siblingGrade.id, sibB.id)) {
    return { ready: true, matched: false, reason: 'پێشتر جووت کراوە' }
  }
  return { ready: true, matched: true, reason: 'هەردوو وانەکە هەن' }
}

const toggleSiblingSelection = (gradeId) => {
  const idx = selectedSiblingIds.value.indexOf(gradeId)
  if (idx > -1) {
    selectedSiblingIds.value.splice(idx, 1)
  } else {
    selectedSiblingIds.value.push(gradeId)
  }
}

const getPairedPartnerName = (gradeId, subjectId) => {
  const pair = pairs.value.find(
    (p) => p.grade_id === gradeId && (p.subject_a_id === subjectId || p.subject_b_id === subjectId)
  )
  if (!pair) return ''
  const partnerId = pair.subject_a_id === subjectId ? pair.subject_b_id : pair.subject_a_id
  const grade = props.grades.find((g) => g.id === gradeId)
  const partner = grade?.subjects?.find((s) => s.id === partnerId)
  return partner?.name || ''
}

const pairAvailableSubjects = computed(() => {
  if (isStageAllTarget.value) {
    const rank = targetStageAllRank.value
    const gradesInStage = selectedGradesList.value.filter((g) => g.stage_rank === rank)
    const map = new Map()
    for (const g of gradesInStage) {
      for (const s of getEligibleSubjects(g)) {
        if (excludedSubjectIds.value.includes(s.id)) continue
        const normKey = normalizeSubjectName(s.name)
        const used = isSubjectUsedInPair(g.id, s.id)
        if (!map.has(normKey)) {
          map.set(normKey, {
            key: normKey,
            name: s.name,
            count: 1,
            pairedCount: used ? 1 : 0,
          })
        } else {
          const entry = map.get(normKey)
          entry.count++
          if (used) entry.pairedCount++
        }
      }
    }
    return Array.from(map.values())
      .map((item) => {
        const allPaired = item.pairedCount >= item.count
        const remaining = item.count - item.pairedCount
        return {
          ...item,
          alreadyPaired: allPaired,
          statusText: allPaired
            ? 'جووت کراوە'
            : item.pairedCount > 0
              ? `ماوە لە ${toKurdishDigits(remaining)} بەش`
              : '',
        }
      })
      .sort((a, b) => Number(a.alreadyPaired) - Number(b.alreadyPaired))
  }

  const grade = props.grades.find((g) => g.id === Number(pairTarget.value))
  if (!grade) return []
  return getEligibleSubjects(grade)
    .filter((s) => !excludedSubjectIds.value.includes(s.id))
    .map((s) => {
      const used = isSubjectUsedInPair(grade.id, s.id)
      const partnerName = used ? getPairedPartnerName(grade.id, s.id) : ''
      return {
        key: String(s.id),
        id: s.id,
        name: s.name,
        teacher_name: s.teacher_name,
        alreadyPaired: used,
        statusText: used ? (partnerName ? `جووت کراوە لەگەڵ ${partnerName}` : 'جووت کراوە') : '',
      }
    })
    .sort((a, b) => Number(a.alreadyPaired) - Number(b.alreadyPaired))
})

const isOptionDisabledForA = (sub) => {
  return sub.alreadyPaired || (pairSubjectB.value !== '' && String(pairSubjectB.value) === String(sub.key))
}

const isOptionDisabledForB = (sub) => {
  return sub.alreadyPaired || (pairSubjectA.value !== '' && String(pairSubjectA.value) === String(sub.key))
}

const formatPairOptionLabel = (sub, selectedInOtherBox) => {
  if (sub.alreadyPaired) {
    return `${sub.name} (${sub.statusText})`
  }
  if (selectedInOtherBox) {
    return `${sub.name} (هەڵبژێردراوە)`
  }
  if (sub.statusText) {
    return `${sub.name} (${sub.statusText})`
  }
  return sub.name
}

watch(pairSubjectA, (val) => {
  if (val && val === pairSubjectB.value) {
    pairSubjectB.value = ''
  }
})

watch(pairSubjectB, (val) => {
  if (val && val === pairSubjectA.value) {
    pairSubjectA.value = ''
  }
})

watch(
  pairAvailableSubjects,
  (list) => {
    if (pairSubjectA.value) {
      const foundA = list.find((s) => String(s.key) === String(pairSubjectA.value))
      if (!foundA || foundA.alreadyPaired) pairSubjectA.value = ''
    }
    if (pairSubjectB.value) {
      const foundB = list.find((s) => String(s.key) === String(pairSubjectB.value))
      if (!foundB || foundB.alreadyPaired) pairSubjectB.value = ''
    }
  },
  { deep: true }
)

watch(
  pairTarget,
  () => {
    pairSubjectA.value = ''
    pairSubjectB.value = ''
    selectedSiblingIds.value = siblingGradesInSameStage.value.map((g) => g.id)
  },
  { immediate: true }
)

watch(
  siblingGradesInSameStage,
  (newSiblings) => {
    selectedSiblingIds.value = newSiblings.map((g) => g.id)
  }
)

const addPair = () => {
  if (!pairSubjectA.value || !pairSubjectB.value) {
    toast.warning('تکایە هەردوو وانەکە هەڵبژێرە')
    return
  }
  if (pairSubjectA.value === pairSubjectB.value) {
    toast.warning('ناتوانیت هەمان وانە لەگەڵ خۆی بکەیت بە جووت')
    return
  }

  if (isStageAllTarget.value) {
    const rank = targetStageAllRank.value
    const gradesInStage = selectedGradesList.value.filter((g) => g.stage_rank === rank)
    let added = 0
    for (const g of gradesInStage) {
      const subA = findSubjectByNormalizedName(g, pairSubjectA.value)
      const subB = findSubjectByNormalizedName(g, pairSubjectB.value)
      if (subA && subB && !isSubjectUsedInPair(g.id, subA.id) && !isSubjectUsedInPair(g.id, subB.id)) {
        pairs.value.push({
          grade_id: g.id,
          subject_a_id: subA.id,
          subject_b_id: subB.id,
        })
        added++
      }
    }
    if (added > 0) {
      toast.success(`جووتەکە بۆ ${added} بەشی هەمان قۆناغ زیادکرا`)
      pairSubjectA.value = ''
      pairSubjectB.value = ''
    } else {
      toast.info('ئەم دوو وانەیە پێشتر جووت کراون یان لە هەمان بەشدا بەیەکەوە نین')
    }
    return
  }

  const gId = Number(pairTarget.value)
  const aId = Number(pairSubjectA.value)
  const bId = Number(pairSubjectB.value)

  if (isSubjectUsedInPair(gId, aId) || isSubjectUsedInPair(gId, bId)) {
    toast.warning('یەکێک لەم وانانە پێشتر لە جووتێکی تردایە بۆ ئەم قۆناغە')
    return
  }

  pairs.value.push({ grade_id: gId, subject_a_id: aId, subject_b_id: bId })

  // Also apply to selected sibling departments in the same stage if enabled
  let siblingAdded = 0
  if (applyPairToSiblings.value && selectedSiblingIds.value.length > 0 && selectedPairGrade.value) {
    const sourceSubA = (selectedPairGrade.value.subjects || []).find((s) => s.id === aId)
    const sourceSubB = (selectedPairGrade.value.subjects || []).find((s) => s.id === bId)
    if (sourceSubA && sourceSubB) {
      const normA = normalizeSubjectName(sourceSubA.name)
      const normB = normalizeSubjectName(sourceSubB.name)

      for (const sib of siblingGradesInSameStage.value) {
        if (!selectedSiblingIds.value.includes(sib.id)) continue
        const sibA = findSubjectByNormalizedName(sib, normA)
        const sibB = findSubjectByNormalizedName(sib, normB)
        if (sibA && sibB && !isSubjectUsedInPair(sib.id, sibA.id) && !isSubjectUsedInPair(sib.id, sibB.id)) {
          pairs.value.push({
            grade_id: sib.id,
            subject_a_id: sibA.id,
            subject_b_id: sibB.id,
          })
          siblingAdded++
        }
      }
    }
  }

  pairSubjectA.value = ''
  pairSubjectB.value = ''

  if (siblingAdded > 0) {
    toast.success(`جووتەکە زیادکرا و هاوکات بۆ ${siblingAdded} بەشی تری هەمان قۆناغیش جێبەجێ کرا`)
  } else {
    toast.success('جووتکردنی وانەکان زیادکرا')
  }
}

const getCopyableSiblingsForPair = (pair) => {
  const sourceGrade = props.grades.find((g) => g.id === pair.grade_id)
  if (!sourceGrade) return []
  const subA = (sourceGrade.subjects || []).find((s) => s.id === pair.subject_a_id)
  const subB = (sourceGrade.subjects || []).find((s) => s.id === pair.subject_b_id)
  if (!subA || !subB) return []

  const normA = normalizeSubjectName(subA.name)
  const normB = normalizeSubjectName(subB.name)

  return selectedGradesList.value.filter((g) => {
    if (g.id === sourceGrade.id || g.stage_rank !== sourceGrade.stage_rank) return false
    const sibA = findSubjectByNormalizedName(g, normA)
    const sibB = findSubjectByNormalizedName(g, normB)
    return !!(sibA && sibB && !isSubjectUsedInPair(g.id, sibA.id) && !isSubjectUsedInPair(g.id, sibB.id))
  })
}

const copyPairToSameStageSiblings = (pair) => {
  const sourceGrade = props.grades.find((g) => g.id === pair.grade_id)
  if (!sourceGrade) return
  const subA = (sourceGrade.subjects || []).find((s) => s.id === pair.subject_a_id)
  const subB = (sourceGrade.subjects || []).find((s) => s.id === pair.subject_b_id)
  if (!subA || !subB) return

  const normA = normalizeSubjectName(subA.name)
  const normB = normalizeSubjectName(subB.name)
  const targets = getCopyableSiblingsForPair(pair)

  let added = 0
  for (const sib of targets) {
    const sibA = findSubjectByNormalizedName(sib, normA)
    const sibB = findSubjectByNormalizedName(sib, normB)
    if (sibA && sibB) {
      pairs.value.push({
        grade_id: sib.id,
        subject_a_id: sibA.id,
        subject_b_id: sibB.id,
      })
      added++
    }
  }

  if (added > 0) {
    toast.success(`هەمان جووت بۆ ${added} بەشی تری هەمان قۆناغ زیادکرا`)
  }
}

const removePair = (index) => {
  pairs.value.splice(index, 1)
}

const describePair = (pair) => {
  const grade = props.grades.find((g) => g.id === pair.grade_id)
  const subA = grade?.subjects?.find((s) => s.id === pair.subject_a_id)
  const subB = grade?.subjects?.find((s) => s.id === pair.subject_b_id)
  return {
    gradeLabel: formatGradeLabel(grade),
    aName: subA?.name || `#${pair.subject_a_id}`,
    bName: subB?.name || `#${pair.subject_b_id}`,
  }
}

// Notes helpers
const addNote = () => notes.value.push('')
const removeNote = (idx) => notes.value.splice(idx, 1)
const addTimeNote = () => timeNotes.value.push('')
const removeTimeNote = (idx) => timeNotes.value.splice(idx, 1)

// Subject Day Placement Rules helpers
const formatRuleShortText = (rule) => {
  const daysStr = toKurdishDigits(rule.days_count)
  if (rule.rule_type === 'avoid_start') return `لە ${daysStr} ڕۆژی سەرەتا نەبێت`
  if (rule.rule_type === 'prefer_start') return `لە ${daysStr} ڕۆژی سەرەتا بێت`
  return `لە ${daysStr} ڕۆژی کۆتایی بێت`
}

const findActiveRuleForSubject = (scope, gradeId, subjectId, subjectName) => {
  const norm = normalizeSubjectName(subjectName)
  // Global rule applies to both 'all' and any specific grade
  const globalRule = subjectRules.value.find(
    (r) => r.scope === 'all' && normalizeSubjectName(r.subject_name) === norm
  )
  if (globalRule) {
    return { rule: globalRule, isGlobal: true }
  }

  if (scope === 'grade' && gradeId) {
    const gradeRule = subjectRules.value.find(
      (r) =>
        r.scope === 'grade' &&
        Number(r.grade_id) === Number(gradeId) &&
        ((r.subject_id && subjectId && Number(r.subject_id) === Number(subjectId)) ||
          normalizeSubjectName(r.subject_name) === norm)
    )
    if (gradeRule) {
      return { rule: gradeRule, isGlobal: false }
    }
  }

  return null
}

const ruleAvailableSubjects = computed(() => {
  if (ruleScope.value === 'all') {
    const map = new Map()
    for (const g of selectedGradesList.value) {
      for (const s of getEligibleSubjects(g)) {
        if (excludedSubjectIds.value.includes(s.id)) continue
        const normKey = normalizeSubjectName(s.name)
        const gradeSpecificRule = subjectRules.value.find(
          (r) =>
            r.scope === 'grade' &&
            Number(r.grade_id) === Number(g.id) &&
            ((r.subject_id && Number(r.subject_id) === Number(s.id)) ||
              normalizeSubjectName(r.subject_name) === normKey)
        )
        if (!map.has(normKey)) {
          map.set(normKey, {
            key: normKey,
            name: s.name,
            count: 1,
            ruledGradeCount: gradeSpecificRule ? 1 : 0,
          })
        } else {
          const entry = map.get(normKey)
          entry.count++
          if (gradeSpecificRule) entry.ruledGradeCount++
        }
      }
    }

    return Array.from(map.values())
      .map((item) => {
        const globalMatch = findActiveRuleForSubject('all', null, null, item.name)
        if (globalMatch) {
          return {
            ...item,
            hasRule: true,
            statusText: formatRuleShortText(globalMatch.rule),
          }
        }
        if (item.ruledGradeCount >= item.count) {
          return {
            ...item,
            hasRule: true,
            statusText: 'یاسای بۆ دانراوە لە هەموو قۆناغەکان',
          }
        }
        return {
          ...item,
          hasRule: false,
          statusText:
            item.ruledGradeCount > 0
              ? `یاسا هەیە لە ${toKurdishDigits(item.ruledGradeCount)} قۆناغ`
              : '',
        }
      })
      .sort((a, b) => Number(a.hasRule) - Number(b.hasRule))
  }

  const gradeId = Number(ruleScope.value)
  const grade = props.grades.find((g) => g.id === gradeId)
  if (!grade) return []
  return getEligibleSubjects(grade)
    .filter((s) => !excludedSubjectIds.value.includes(s.id))
    .map((s) => {
      const match = findActiveRuleForSubject('grade', gradeId, s.id, s.name)
      return {
        key: String(s.id),
        id: s.id,
        name: s.name,
        hasRule: !!match,
        statusText: match
          ? (match.isGlobal ? 'یاسای گشتی: ' : '') + formatRuleShortText(match.rule)
          : '',
      }
    })
    .sort((a, b) => Number(a.hasRule) - Number(b.hasRule))
})

const formatRuleOptionLabel = (sub) => {
  if (sub.hasRule) {
    return `${sub.name} (${sub.statusText})`
  }
  if (sub.statusText) {
    return `${sub.name} (${sub.statusText})`
  }
  return sub.name
}

watch(ruleScope, () => {
  ruleSubjectKey.value = ''
})

watch(
  ruleAvailableSubjects,
  (list) => {
    if (ruleSubjectKey.value) {
      const found = list.find((s) => String(s.key) === String(ruleSubjectKey.value))
      if (!found || found.hasRule) {
        ruleSubjectKey.value = ''
      }
    }
  },
  { deep: true }
)

const addSubjectRule = () => {
  if (!ruleSubjectKey.value) {
    toast.warning('تکایە وانەکە هەڵبژێرە')
    return
  }

  const days = Math.max(1, Math.min(30, parseInt(ruleDaysCount.value) || 2))
  const isAll = ruleScope.value === 'all'
  const selectedSub = ruleAvailableSubjects.value.find((s) => s.key === String(ruleSubjectKey.value))
  if (!selectedSub || selectedSub.hasRule) {
    toast.info('ئەم وانەیە پێشتر یاسای بۆ دانراوە')
    return
  }

  const gradeId = isAll ? null : Number(ruleScope.value)
  const subjectId = isAll ? null : selectedSub.id

  const existing = findActiveRuleForSubject(isAll ? 'all' : 'grade', gradeId, subjectId, selectedSub.name)
  if (existing) {
    toast.info('ئەم وانەیە پێشتر یاسای بۆ دانراوە، سەرەتا یاسا کۆنەکە لاببە')
    return
  }

  subjectRules.value.push({
    id: 'sr-' + Date.now() + '-' + Math.floor(Math.random() * 1000),
    scope: isAll ? 'all' : 'grade',
    grade_id: gradeId,
    subject_id: subjectId,
    subject_name: selectedSub.name,
    rule_type: ruleType.value,
    days_count: days,
  })

  ruleSubjectKey.value = ''
  toast.success('یاسای ڕۆژی وانەکە زیادکرا')
}

const removeSubjectRule = (idx) => {
  subjectRules.value.splice(idx, 1)
}

const describeSubjectRule = (rule) => {
  const daysStr = toKurdishDigits(rule.days_count)
  let scopeLabel = 'هەموو قۆناغ و بەشەکان'
  if (rule.scope === 'grade' && rule.grade_id) {
    const g = props.grades.find((x) => x.id === rule.grade_id)
    scopeLabel = formatGradeLabel(g) || `قۆناغی #${rule.grade_id}`
  }

  if (rule.rule_type === 'avoid_start') {
    return {
      scopeLabel,
      badge: `لە ${daysStr} ڕۆژی سەرەتادا نەبێت`,
      badgeClass: 'bg-red-100 text-red-700 border-red-200',
      cardClass: 'border-red-200 bg-red-50/60',
    }
  }
  if (rule.rule_type === 'prefer_start') {
    return {
      scopeLabel,
      badge: `لە ${daysStr} ڕۆژی سەرەتادا بێت`,
      badgeClass: 'bg-emerald-100 text-emerald-700 border-emerald-200',
      cardClass: 'border-emerald-200 bg-emerald-50/60',
    }
  }
  return {
    scopeLabel,
    badge: `لە ${daysStr} ڕۆژی کۆتاییدا بێت`,
    badgeClass: 'bg-purple-100 text-purple-700 border-purple-200',
    cardClass: 'border-purple-200 bg-purple-50/60',
  }
}

// Time Groups helpers
const hasRoomTimeSlotsForActiveShift = computed(() => {
  return buildRoomTimeGroups(activeShift.value).length > 0
})

const syncTimeGroupsFromRooms = () => {
  const fromRooms = buildRoomTimeGroups(activeShift.value)
  if (!fromRooms.length) {
    toast.warning('هیچ کات و دابەشکردنێکی هۆڵ (Rooms) بۆ ئەم دەوامە تۆمار نەکراوە')
    return
  }
  timeGroups.value = fromRooms
  toast.success(`کات و قۆناغەکان لە هۆڵەکانەوە (Rooms) نوێکرانەوە (${toKurdishDigits(fromRooms.length)} کات)`)
}

const syncSectorsFromRooms = () => {
  const rooms = props.roomSummary?.rooms || []
  if (!rooms.length) {
    toast.warning('هیچ هۆڵێکی چالاک لە بەشی Rooms نەدۆزرایەوە')
    return
  }
  proctoringSectorsCount.value = props.roomSummary.sectors_count || rooms.length
  proctoringSectorNames.value = { ...(props.roomSummary.sector_names || {}) }
  toast.success(`ناو و ژمارەی کەرتەکان لە هۆڵەکانەوە (${toKurdishDigits(rooms.length)} هۆڵ) هاوتاکران`)
}

const addTimeGroup = () => {
  const preset = TIME_COLOR_PRESETS[timeGroups.value.length % (TIME_COLOR_PRESETS.length - 1)]
  timeGroups.value.push({
    id: 'tg-' + Date.now(),
    time: activeShift.value === 'morning' ? '٩:٠٠' : '٣:٠٠',
    bg_color: preset.bg_color,
    header_bg: preset.header_bg,
    header_text: preset.header_text,
    grade_ids: [],
  })
}

const removeTimeGroup = (idx) => {
  timeGroups.value.splice(idx, 1)
}

const setTimeGroupColor = (group, preset) => {
  group.bg_color = preset.bg_color
  group.header_bg = preset.header_bg
  group.header_text = preset.header_text
}

const toggleGradeInTimeGroup = (group, gradeId) => {
  const exists = group.grade_ids.includes(gradeId)
  if (exists) {
    group.grade_ids = group.grade_ids.filter((id) => id !== gradeId)
  } else {
    // Remove from any other time group first so each grade has one time/color
    for (const tg of timeGroups.value) {
      tg.grade_ids = tg.grade_ids.filter((id) => id !== gradeId)
    }
    group.grade_ids.push(gradeId)
  }
}

const areAllStageOneInGroup = (group) => {
  if (stageOneGrades.value.length === 0) return false
  return stageOneGrades.value.every((g) => group.grade_ids.includes(g.id))
}

const toggleAllStageOneInTimeGroup = (group) => {
  const ids = stageOneGrades.value.map((g) => g.id)
  if (areAllStageOneInGroup(group)) {
    group.grade_ids = group.grade_ids.filter((id) => !ids.includes(id))
  } else {
    for (const tg of timeGroups.value) {
      tg.grade_ids = tg.grade_ids.filter((id) => !ids.includes(id))
    }
    group.grade_ids.push(...ids)
  }
}

const formatTimeGroupLabel = (group) => {
  const activeIds = group.grade_ids.filter((id) => selectedGradeIds.value.includes(id))
  if (activeIds.length === 0) return ''

  const s1Ids = stageOneGrades.value.map((g) => g.id)
  const allS1Included = s1Ids.length > 1 && s1Ids.every((id) => activeIds.includes(id))

  const names = []
  let addedStage1 = false
  for (const g of selectedGradesList.value) {
    if (!activeIds.includes(g.id)) continue
    if (allS1Included && g.stage_rank === 1) {
      if (!addedStage1) {
        names.push('یەکەم')
        addedStage1 = true
      }
    } else {
      const cleanName = g.class_name.replace(/^قۆناغی\s+/u, '').trim()
      if (g.stage_rank === 1 && g.department_short) {
        names.push(`${cleanName} (${g.department_short})`)
      } else {
        names.push(cleanName)
      }
    }
  }

  const timeText = toKurdishDigits(group.time || '٣:٠٠')
  return `قۆناغەکانی ( ${names.join(' و ')} ) کاتژمێر ( ${timeText} ) تاقیکردنەوەکانیان دەستپێدەکات.`
}

const buildTimeGroupsPayload = () => {
  return timeGroups.value
    .map((tg) => {
      const validIds = tg.grade_ids.filter((id) => selectedGradeIds.value.includes(id))
      return {
        id: tg.id,
        time: tg.time || '',
        bg_color: tg.bg_color || '',
        header_bg: tg.header_bg || '',
        header_text: tg.header_text || '',
        grade_ids: validIds,
        label: formatTimeGroupLabel(tg),
      }
    })
    .filter((tg) => tg.grade_ids.length > 0)
}

const activeTimeGroupsForPreview = computed(() => buildTimeGroupsPayload())

const applyTimeGroupsToScheduleData = () => {
  if (!scheduleData.value) return
  const payload = buildTimeGroupsPayload()
  const gradeMap = new Map()
  for (const tg of payload) {
    for (const gId of tg.grade_ids) {
      gradeMap.set(gId, tg)
    }
  }

  for (const col of scheduleData.value.columns || []) {
    const tg = gradeMap.get(col.grade_id)
    col.exam_time = tg?.time || null
    col.bg_color = tg?.bg_color || null
    col.header_bg = tg?.header_bg || null
    col.header_text = tg?.header_text || null
  }

  for (const grp of scheduleData.value.header_groups?.groups || []) {
    for (const subCol of grp.columns || []) {
      const tg = gradeMap.get(subCol.grade_id)
      subCol.exam_time = tg?.time || null
      subCol.bg_color = tg?.bg_color || null
      subCol.header_bg = tg?.header_bg || null
      subCol.header_text = tg?.header_text || null
    }
    const bgs = [...new Set((grp.columns || []).map((c) => c.header_bg || ''))]
    if (bgs.length === 1 && bgs[0] !== '') {
      grp.header_bg = grp.columns[0].header_bg
      grp.header_text = grp.columns[0].header_text
    } else {
      grp.header_bg = null
      grp.header_text = null
    }
  }

  scheduleData.value.time_groups = payload
}

// Generate Schedule
const generateSchedule = async (shuffle = false) => {
  if (!startDate.value || !endDate.value) {
    toast.error('تکایە بەرواری دەستپێک و کۆتایی دیاری بکە')
    return
  }
  if (selectedGradeIds.value.length === 0) {
    toast.error('تکایە لانیکەم یەک قۆناغ هەڵبژێرە')
    return
  }
  if (isPracticalMode.value) {
    const totalEligiblePractical = selectedGradesList.value.reduce(
      (sum, g) => sum + getEligibleSubjects(g).filter((s) => !excludedSubjectIds.value.includes(s.id)).length,
      0
    )
    if (totalEligiblePractical === 0) {
      toast.error('هیچ وانەیەکی پراکتیکی چالاک بۆ قۆناغە هەڵبژێردراوەکان نییە')
      return
    }
  }

  isGenerating.value = true
  selectedCells.value = []

  try {
    const { data } = await axios.post(route('exam-schedule.generate'), {
      exam_type: examType.value,
      start_date: startDate.value,
      end_date: endDate.value,
      excluded_dates: excludedDates.value,
      use_kurdish_digits: useKurdishDigits.value,
      selected_grade_ids: selectedGradeIds.value,
      excluded_subject_ids: excludedSubjectIds.value,
      pairs: pairs.value,
      sync_same_teacher_same_subject: syncSameTeacherSameSubject.value,
      sync_stage_one_common: syncStageOneCommon.value,
      sync_same_teacher_all: syncSameTeacherAll.value,
      avoid_teacher_other_time_slot: avoidTeacherOtherTimeSlot.value,
      avoid_teacher_same_slot: avoidTeacherSameSlot.value,
      max_labs_per_slot: Math.max(0, parseInt(maxLabsPerSlot.value) || 0),
      practical_time_slots: practicalTimeSlots.value.filter((t) => t.trim() !== ''),
      practical_labs: practicalLabs.value.filter((l) => l.trim() !== ''),
      max_groups_per_teacher_slot: Math.max(1, Math.min(6, parseInt(maxGroupsPerTeacherSlot.value) || 2)),
      practical_grade_groups: practicalGradeGroups.value,
      practical_sync_groups: practicalSyncGroups.value,
      practical_lab_rules: practicalLabRules.value,
      subject_rules: subjectRules.value,
      shuffle,
      notes: notes.value.filter((n) => n.trim() !== ''),
      time_notes: timeNotes.value.filter((n) => n.trim() !== ''),
      time_groups: buildTimeGroupsPayload(),
    })

    scheduleData.value = data.schedule_data
    warnings.value = data.warnings || []
    stats.value = data.stats || null
    showConfigPanel.value = false

    if (warnings.value.length > 0) {
      toast.warning(data.message)
    } else {
      toast.success(data.message)
    }
  } catch (err) {
    const msg = err.response?.data?.message || 'هەڵەیەک ڕوویدا لە کاتی دروستکردنی خشتەکەدا'
    toast.error(msg)
  } finally {
    isGenerating.value = false
  }
}

// Keep live notes & time groups synced into scheduleData when edited
watch(
  [notes, timeNotes, timeGroups],
  () => {
    if (scheduleData.value) {
      scheduleData.value.notes = notes.value.filter((n) => n.trim() !== '')
      scheduleData.value.time_notes = timeNotes.value.filter((n) => n.trim() !== '')
      applyTimeGroupsToScheduleData()
    }
  },
  { deep: true }
)

// Interactive Cell Swapping & Multi-Cell Moving (Ctrl + Click)
const isCellSelected = (rowIndex, gradeId) => {
  const gKey = String(gradeId)
  return selectedCells.value.some((c) => c.rowIndex === rowIndex && c.gradeId === gKey)
}

const clearSelectedCells = () => {
  selectedCells.value = []
}

const canShiftSelectedUp = computed(() => {
  if (!scheduleData.value || selectedCells.value.length === 0) return false
  return selectedCells.value.every((c) => c.rowIndex > 0)
})

const canShiftSelectedDown = computed(() => {
  if (!scheduleData.value || selectedCells.value.length === 0) return false
  const maxIdx = (scheduleData.value.rows?.length || 1) - 1
  return selectedCells.value.every((c) => c.rowIndex < maxIdx)
})

// Direct Pair & Unpair inside the Schedule Grid (Ctrl+Click or Drag & Drop)
const draggingExamCell = ref(null) // { rowIndex, gradeId, subIndex: number | null }
const dragOverExamCell = ref(null) // { rowIndex, gradeId, mode: 'pair' | 'move' }
const detachingSubject = ref(null) // { rowIndex, gradeId, subIndex, subjectName }

const canPairSelected = computed(() => {
  if (!scheduleData.value || selectedCells.value.length !== 2) return false
  const [a, b] = selectedCells.value
  if (a.gradeId !== b.gradeId || a.rowIndex === b.rowIndex) return false
  const rows = scheduleData.value.rows || []
  const cellA = rows[a.rowIndex]?.cells?.[a.gradeId]
  const cellB = rows[b.rowIndex]?.cells?.[b.gradeId]
  return cellA?.subjects?.length === 1 && cellB?.subjects?.length === 1
})

const canUnpairSelected = computed(() => {
  if (!scheduleData.value || selectedCells.value.length !== 1) return false
  const [c] = selectedCells.value
  const cell = scheduleData.value.rows?.[c.rowIndex]?.cells?.[c.gradeId]
  return (cell?.subjects?.length || 0) > 1
})

const selectedPairedCellSubjects = computed(() => {
  if (!canUnpairSelected.value || !scheduleData.value) return []
  const [c] = selectedCells.value
  const cell = scheduleData.value.rows?.[c.rowIndex]?.cells?.[c.gradeId]
  return (cell?.subjects || []).map((s, idx) => ({
    rowIndex: c.rowIndex,
    gradeId: c.gradeId,
    subIndex: idx,
    name: s.name,
  }))
})

const cancelDetachingSubject = () => {
  detachingSubject.value = null
}

const startDetachingSubject = (rowIndex, gradeId, subIndex) => {
  if (!scheduleData.value) return
  const gKey = String(gradeId)
  const cell = scheduleData.value.rows?.[rowIndex]?.cells?.[gKey]
  if (!cell?.subjects || cell.subjects.length < 2 || !cell.subjects[subIndex]) return
  clearSelectedCells()
  detachingSubject.value = {
    rowIndex,
    gradeId: gKey,
    subIndex,
    subjectName: cell.subjects[subIndex].name,
  }
}

const isDetachTargetCell = (rowIndex, gradeId) => {
  if (!detachingSubject.value || !scheduleData.value) return null
  const gKey = String(gradeId)
  if (detachingSubject.value.gradeId !== gKey || detachingSubject.value.rowIndex === rowIndex) {
    return null
  }
  const targetCell = scheduleData.value.rows?.[rowIndex]?.cells?.[gKey]
  if (!targetCell?.subjects?.length) return 'move'
  if (targetCell.subjects.length === 1) return 'pair'
  return null
}

const moveSingleSubjectFromPair = (fromRowIdx, fromSubIdx, toRowIdx, gradeId) => {
  if (!scheduleData.value) return false
  const gKey = String(gradeId)
  const rows = scheduleData.value.rows || []
  if (
    fromRowIdx === toRowIdx ||
    fromRowIdx < 0 ||
    toRowIdx < 0 ||
    fromRowIdx >= rows.length ||
    toRowIdx >= rows.length
  ) {
    return false
  }
  const sourceCell = rows[fromRowIdx]?.cells?.[gKey]
  if (!sourceCell?.subjects || sourceCell.subjects.length < 2 || !sourceCell.subjects[fromSubIdx]) {
    return false
  }

  const targetCell = rows[toRowIdx]?.cells?.[gKey]
  const targetLen = targetCell?.subjects?.length || 0
  if (targetLen > 1) {
    toast.warning('ئەم خانەیە پێشتر دوو وانەی تێدایە — تەنها دەتوانیت بیخەیتە سەر وانەیەکی تاک یان ڕۆژێکی بەتاڵ')
    return false
  }

  const movedSub = sourceCell.subjects[fromSubIdx]
  const remaining = sourceCell.subjects.filter((_, idx) => idx !== fromSubIdx)

  rows[fromRowIdx].cells[gKey] = {
    is_paired: remaining.length > 1,
    is_synced: false,
    subjects: remaining,
  }

  if (targetLen === 1) {
    const existingSub = targetCell.subjects[0]
    rows[toRowIdx].cells[gKey] = {
      is_paired: true,
      is_synced: false,
      subjects: [existingSub, movedSub],
    }
    cancelDetachingSubject()
    clearSelectedCells()
    toast.success(`وانەی «${bidiName(movedSub.name)}» جیاکرایەوە و لەگەڵ «${bidiName(existingSub.name)}» هاوجووت کرا`)
    return true
  }

  rows[toRowIdx].cells[gKey] = {
    is_paired: false,
    is_synced: false,
    subjects: [movedSub],
  }
  cancelDetachingSubject()
  clearSelectedCells()
  const dayLabel = rows[toRowIdx]?.day_name
    ? `${rows[toRowIdx].day_name} (${rows[toRowIdx].formatted_date || ''})`
    : `ڕۆژی ${toKurdishDigits(toRowIdx + 1)}`
  toast.success(`وانەی «${bidiName(movedSub.name)}» جیاکرایەوە و گواسترایەوە بۆ ${bidiName(dayLabel)}`)
  return true
}

const pairTwoCells = (fromRowIdx, toRowIdx, gradeId) => {
  if (!scheduleData.value) return false
  const gKey = String(gradeId)
  const rows = scheduleData.value.rows || []
  if (
    fromRowIdx === toRowIdx ||
    fromRowIdx < 0 ||
    toRowIdx < 0 ||
    fromRowIdx >= rows.length ||
    toRowIdx >= rows.length
  ) {
    return false
  }
  const fromCell = rows[fromRowIdx]?.cells?.[gKey]
  const toCell = rows[toRowIdx]?.cells?.[gKey]
  if (fromCell?.subjects?.length !== 1 || toCell?.subjects?.length !== 1) {
    toast.warning('تەنها دوو وانەی تاک لە هەمان ستووندا دەتوانرێت هاوجووت بکرێن')
    return false
  }

  const subFirst = toCell.subjects[0]
  const subSecond = fromCell.subjects[0]

  rows[toRowIdx].cells[gKey] = {
    is_paired: true,
    is_synced: false,
    subjects: [subFirst, subSecond],
  }
  rows[fromRowIdx].cells[gKey] = null
  clearSelectedCells()
  toast.success(`وانەکانی «${bidiName(subFirst.name)}» و «${bidiName(subSecond.name)}» هاوجووت کران`)
  return true
}

const pairSelectedCells = () => {
  if (!canPairSelected.value) return
  const [a, b] = selectedCells.value
  const targetRow = Math.min(a.rowIndex, b.rowIndex)
  const sourceRow = Math.max(a.rowIndex, b.rowIndex)
  pairTwoCells(sourceRow, targetRow, a.gradeId)
}

const unpairCell = (rowIndex, gradeId) => {
  if (!scheduleData.value) return false
  const gKey = String(gradeId)
  const rows = scheduleData.value.rows || []
  const cell = rows[rowIndex]?.cells?.[gKey]
  if (!cell || !cell.subjects || cell.subjects.length < 2) return false

  let emptyRowIdx = -1
  let bestDist = Infinity
  for (let i = 0; i < rows.length; i++) {
    if (i === rowIndex) continue
    const candidate = rows[i]?.cells?.[gKey]
    if (!candidate || !candidate.subjects || candidate.subjects.length === 0) {
      const dist = Math.abs(i - rowIndex)
      if (dist < bestDist) {
        bestDist = dist
        emptyRowIdx = i
      }
    }
  }

  if (emptyRowIdx === -1) {
    startDetachingSubject(rowIndex, gKey, 1)
    toast.info(
      `ڕۆژی بەتاڵ نییە — کلیک لەسەر هەر وانەیەکی تاک بکە لە هەمان ستووندا بۆ هاوجووتکردنی «${bidiName(cell.subjects[1].name)}» لەگەڵی`
    )
    return false
  }

  const keptSubject = cell.subjects[0]
  const movedSubjects = cell.subjects.slice(1)

  rows[rowIndex].cells[gKey] = {
    is_paired: false,
    is_synced: false,
    subjects: [keptSubject],
  }
  rows[emptyRowIdx].cells[gKey] = {
    is_paired: movedSubjects.length > 1,
    is_synced: false,
    subjects: movedSubjects,
  }

  clearSelectedCells()
  const dayLabel = rows[emptyRowIdx]?.day_name
    ? `${rows[emptyRowIdx].day_name} (${rows[emptyRowIdx].formatted_date || ''})`
    : `ڕۆژی ${toKurdishDigits(emptyRowIdx + 1)}`
  toast.success(`وانەی «${bidiName(movedSubjects[0].name)}» لە هاوجووتی لێککرایەوە و گواسترایەوە بۆ ${bidiName(dayLabel)}`)
  return true
}

const unpairSelectedCell = () => {
  if (!canUnpairSelected.value) return
  const [c] = selectedCells.value
  unpairCell(c.rowIndex, c.gradeId)
}

const onExamCellDragStart = (rowIndex, gradeId, event) => {
  if (!scheduleData.value) return
  const gKey = String(gradeId)
  const cell = scheduleData.value.rows?.[rowIndex]?.cells?.[gKey]
  if (!cell?.subjects?.length) {
    event?.preventDefault()
    return
  }
  draggingExamCell.value = { rowIndex, gradeId: gKey, subIndex: null }
  if (event?.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', `cell:${rowIndex}:${gKey}`)
  }
}

const onExamSubjectDragStart = (rowIndex, gradeId, subIndex, event) => {
  if (!scheduleData.value) return
  const gKey = String(gradeId)
  const cell = scheduleData.value.rows?.[rowIndex]?.cells?.[gKey]
  if (!cell?.subjects?.[subIndex]) {
    event?.preventDefault()
    return
  }
  draggingExamCell.value = { rowIndex, gradeId: gKey, subIndex }
  if (event?.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', `sub:${rowIndex}:${gKey}:${subIndex}`)
  }
}

const onExamCellDragOver = (rowIndex, gradeId, event) => {
  if (!draggingExamCell.value) return
  const gKey = String(gradeId)
  if (draggingExamCell.value.gradeId !== gKey || draggingExamCell.value.rowIndex === rowIndex) {
    return
  }
  const rows = scheduleData.value?.rows || []
  const sourceCell = rows[draggingExamCell.value.rowIndex]?.cells?.[gKey]
  const targetCell = rows[rowIndex]?.cells?.[gKey]
  const isSingleSubDrag = draggingExamCell.value.subIndex !== null && draggingExamCell.value.subIndex !== undefined
  const canPair = (isSingleSubDrag || sourceCell?.subjects?.length === 1) && targetCell?.subjects?.length === 1
  const canMoveToEmpty = !targetCell?.subjects?.length

  if (!canPair && !canMoveToEmpty) return

  event.preventDefault()
  if (event.dataTransfer) {
    event.dataTransfer.dropEffect = 'move'
  }
  dragOverExamCell.value = { rowIndex, gradeId: gKey, mode: canPair ? 'pair' : 'move' }
}

const onExamCellDrop = (rowIndex, gradeId, event) => {
  event.preventDefault()
  if (!draggingExamCell.value || !scheduleData.value) return
  const gKey = String(gradeId)
  const { rowIndex: fromRowIdx, gradeId: fromGradeId, subIndex: fromSubIdx } = draggingExamCell.value
  draggingExamCell.value = null
  dragOverExamCell.value = null

  if (fromGradeId !== gKey || fromRowIdx === rowIndex) return

  if (fromSubIdx !== null && fromSubIdx !== undefined) {
    moveSingleSubjectFromPair(fromRowIdx, fromSubIdx, rowIndex, gKey)
    return
  }

  const rows = scheduleData.value.rows || []
  const sourceCell = rows[fromRowIdx]?.cells?.[gKey]
  const targetCell = rows[rowIndex]?.cells?.[gKey]

  if (sourceCell?.subjects?.length === 1 && targetCell?.subjects?.length === 1) {
    pairTwoCells(fromRowIdx, rowIndex, gKey)
  } else if (!targetCell?.subjects?.length) {
    rows[rowIndex].cells[gKey] = sourceCell
    rows[fromRowIdx].cells[gKey] = null
    clearSelectedCells()
    toast.info('شوێنی تاقیکردنەوەکە گواسترایەوە')
  }
}

const onExamCellDragEnd = () => {
  draggingExamCell.value = null
  dragOverExamCell.value = null
}

const shiftSelectedCells = (delta, silent = false) => {
  if (!scheduleData.value || selectedCells.value.length === 0 || delta === 0) return false
  const rows = scheduleData.value.rows
  const step = delta > 0 ? 1 : -1
  const steps = Math.abs(delta)

  // Validate bounds before mutating anything
  const outOfBounds = selectedCells.value.some((c) => {
    const target = c.rowIndex + delta
    return target < 0 || target >= rows.length
  })
  if (outOfBounds) {
    if (!silent) {
      toast.warning('ناتوانرێت هەموو وانە دیاریکراوەکان بگوازرێنەوە چونکە لە سنووری خشتەکە دەردەچێت')
    }
    return false
  }

  // Group by column (gradeId)
  const byGrade = new Map()
  for (const c of selectedCells.value) {
    if (!byGrade.has(c.gradeId)) byGrade.set(c.gradeId, [])
    byGrade.get(c.gradeId).push(c.rowIndex)
  }

  for (let s = 0; s < steps; s++) {
    for (const [gKey, indices] of byGrade.entries()) {
      // Ascending when moving up, descending when moving down to preserve order without overwriting
      const sorted = [...indices].sort((a, b) => (step < 0 ? a - b : b - a))
      for (const r of sorted) {
        const nextR = r + step
        const temp = rows[r].cells[gKey]
        rows[r].cells[gKey] = rows[nextR].cells[gKey]
        rows[nextR].cells[gKey] = temp
      }
      byGrade.set(
        gKey,
        indices.map((r) => r + step)
      )
    }
  }

  selectedCells.value = selectedCells.value.map((c) => ({
    rowIndex: c.rowIndex + delta,
    gradeId: c.gradeId,
  }))

  if (!silent) {
    const count = selectedCells.value.length
    toast.info(
      count === 1
        ? 'شوێنی تاقیکردنەوەکە گواسترایەوە'
        : `شوێنی ${toKurdishDigits(count)} وانە بەیەکەوە گواسترایەوە`
    )
  }
  return true
}

const moveSelectedCellsToRow = (targetRowIndex, clickedGradeId = null) => {
  if (!scheduleData.value || selectedCells.value.length === 0) return
  const rows = scheduleData.value.rows
  if (targetRowIndex < 0 || targetRowIndex >= rows.length) return

  const uniqueRows = [...new Set(selectedCells.value.map((c) => c.rowIndex))]

  // Fast direct swap when all selected cells are on the SAME row
  if (uniqueRows.length === 1) {
    const fromRow = uniqueRows[0]
    if (fromRow === targetRowIndex) {
      clearSelectedCells()
      return
    }
    const count = selectedCells.value.length
    for (const c of selectedCells.value) {
      const temp = rows[fromRow].cells[c.gradeId]
      rows[fromRow].cells[c.gradeId] = rows[targetRowIndex].cells[c.gradeId]
      rows[targetRowIndex].cells[c.gradeId] = temp
    }
    clearSelectedCells()
    toast.info(
      count === 1
        ? 'شوێنی تاقیکردنەوەکان گۆڕدرا'
        : `شوێنی ${toKurdishDigits(count)} وانە بەیەکەوە گۆڕدرا`
    )
    return
  }

  // Multi-row selection: shift all selected cells by relative delta
  const sameColAnchor = clickedGradeId
    ? selectedCells.value.find((c) => c.gradeId === String(clickedGradeId))
    : null
  const anchorRow = sameColAnchor ? sameColAnchor.rowIndex : Math.min(...uniqueRows)
  const delta = targetRowIndex - anchorRow

  if (delta === 0) {
    clearSelectedCells()
    return
  }

  const moved = shiftSelectedCells(delta, false)
  if (moved) {
    clearSelectedCells()
  }
}

const handleCellClick = (rowIndex, gradeId, event) => {
  if (!scheduleData.value) return
  const gKey = String(gradeId)

  // If detaching a single subject from a paired cell -> drop/re-pair into clicked cell
  if (detachingSubject.value) {
    if (detachingSubject.value.gradeId === gKey && detachingSubject.value.rowIndex === rowIndex) {
      cancelDetachingSubject()
      return
    }
    if (detachingSubject.value.gradeId !== gKey) {
      toast.warning('تەنها لە هەمان ستوونی قۆناغەکەدا دەتوانیت ئەم وانەیە بگوازیتەوە یان هاوجووتی بکەیت')
      return
    }
    moveSingleSubjectFromPair(detachingSubject.value.rowIndex, detachingSubject.value.subIndex, rowIndex, gKey)
    return
  }

  // Ctrl / Cmd + Click: toggle cell in multi-selection
  if (event && (event.ctrlKey || event.metaKey)) {
    const existingIdx = selectedCells.value.findIndex(
      (c) => c.rowIndex === rowIndex && c.gradeId === gKey
    )
    if (existingIdx > -1) {
      selectedCells.value.splice(existingIdx, 1)
    } else {
      selectedCells.value.push({ rowIndex, gradeId: gKey })
    }
    return
  }

  // Normal click with no selection -> select this cell
  if (selectedCells.value.length === 0) {
    selectedCells.value = [{ rowIndex, gradeId: gKey }]
    return
  }

  // Single-cell selection: preserve familiar click-to-swap behavior
  if (selectedCells.value.length === 1) {
    const current = selectedCells.value[0]
    if (current.rowIndex === rowIndex && current.gradeId === gKey) {
      clearSelectedCells()
      return
    }
    if (current.gradeId !== gKey) {
      selectedCells.value = [{ rowIndex, gradeId: gKey }]
      return
    }

    const rows = scheduleData.value.rows
    const fromIdx = current.rowIndex
    const temp = rows[fromIdx].cells[gKey]
    rows[fromIdx].cells[gKey] = rows[rowIndex].cells[gKey]
    rows[rowIndex].cells[gKey] = temp
    clearSelectedCells()
    toast.info('شوێنی تاقیکردنەوەکان گۆڕدرا')
    return
  }

  // Multi-cell selection -> move all selected cells to targetRowIndex
  moveSelectedCellsToRow(rowIndex, gKey)
}

const handleDayCellClick = (rowIndex) => {
  if (!scheduleData.value || selectedCells.value.length === 0) return
  moveSelectedCellsToRow(rowIndex, null)
}

const handleScheduleKeydown = (e) => {
  if (!scheduleData.value) return
  const tag = document.activeElement?.tagName
  if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return

  if (e.key === 'Escape') {
    if (detachingSubject.value) {
      cancelDetachingSubject()
      return
    }
    if (selectedCells.value.length > 0) {
      clearSelectedCells()
    }
    return
  }

  if (selectedCells.value.length === 0) return

  if (e.key === 'ArrowUp') {
    e.preventDefault()
    shiftSelectedCells(-1, true)
  } else if (e.key === 'ArrowDown') {
    e.preventDefault()
    shiftSelectedCells(1, true)
  }
}

onMounted(() => {
  window.addEventListener('keydown', handleScheduleKeydown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', handleScheduleKeydown)
})

// Swap entire days (keep dates fixed, move exams up/down)
const moveRowExams = (rowIndex, direction) => {
  if (!scheduleData.value) return
  const targetIdx = rowIndex + direction
  const rows = scheduleData.value.rows
  if (targetIdx < 0 || targetIdx >= rows.length) return

  const tempCells = rows[rowIndex].cells
  rows[rowIndex].cells = rows[targetIdx].cells
  rows[targetIdx].cells = tempCells
  selectedCells.value = []
}

// Reorder entire columns / stage groups (moves header + all exam cells together)
const draggingHeader = ref(null) // { type: 'group', groupIdx } | { type: 'subcol', groupIdx, subIdx }
const dragOverHeader = ref(null) // { type: 'group', groupIdx } | { type: 'subcol', groupIdx, subIdx }

const rebuildHeaderGroups = (columns) => {
  const groups = []
  let hasMultiColGroup = false

  for (const col of columns) {
    const count = groups.length
    if (count > 0 && groups[count - 1].title === col.stage_title && col.department_label) {
      groups[count - 1].columns.push(col)
      groups[count - 1].colspan = groups[count - 1].columns.length
      hasMultiColGroup = true
    } else {
      groups.push({
        title: col.stage_title,
        colspan: 1,
        columns: [col],
        header_bg: col.header_bg || null,
        header_text: col.header_text || null,
      })
    }
  }

  for (const g of groups) {
    if (g.colspan > 1) {
      const bgs = [...new Set(g.columns.map((c) => c.header_bg || ''))]
      if (bgs.length === 1 && bgs[0] !== '') {
        g.header_bg = g.columns[0].header_bg
        g.header_text = g.columns[0].header_text
      } else {
        g.header_bg = null
        g.header_text = null
      }
    }
  }

  return {
    has_sub_header: hasMultiColGroup,
    groups,
  }
}

const moveHeaderGroupTo = (fromIdx, toIdx) => {
  if (!scheduleData.value?.header_groups?.groups) return
  const groups = [...scheduleData.value.header_groups.groups]
  if (fromIdx === toIdx || fromIdx < 0 || toIdx < 0 || fromIdx >= groups.length || toIdx >= groups.length) {
    return
  }

  const [moved] = groups.splice(fromIdx, 1)
  groups.splice(toIdx, 0, moved)

  const newColumns = groups.flatMap((g) => g.columns || [])
  scheduleData.value.columns = newColumns
  scheduleData.value.header_groups = rebuildHeaderGroups(newColumns)
  toast.info('شوێنی ستوونەکە گواسترایەوە')
}

const moveHeaderGroupBy = (groupIdx, delta) => {
  moveHeaderGroupTo(groupIdx, groupIdx + delta)
}

const moveSubColumnTo = (groupIdx, fromSubIdx, toSubIdx) => {
  if (!scheduleData.value?.header_groups?.groups?.[groupIdx]) return
  const groups = [...scheduleData.value.header_groups.groups]
  const cols = [...(groups[groupIdx].columns || [])]
  if (
    fromSubIdx === toSubIdx ||
    fromSubIdx < 0 ||
    toSubIdx < 0 ||
    fromSubIdx >= cols.length ||
    toSubIdx >= cols.length
  ) {
    return
  }

  const [moved] = cols.splice(fromSubIdx, 1)
  cols.splice(toSubIdx, 0, moved)
  groups[groupIdx] = { ...groups[groupIdx], columns: cols }

  const newColumns = groups.flatMap((g) => g.columns || [])
  scheduleData.value.columns = newColumns
  scheduleData.value.header_groups = rebuildHeaderGroups(newColumns)
  toast.info('شوێنی بەشەکە گۆڕدرا')
}

const moveSubColumnBy = (groupIdx, subIdx, delta) => {
  moveSubColumnTo(groupIdx, subIdx, subIdx + delta)
}

const onGroupDragStart = (groupIdx, event) => {
  draggingHeader.value = { type: 'group', groupIdx }
  if (event?.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', `group:${groupIdx}`)
  }
}

const onGroupDragOver = (groupIdx, event) => {
  if (!draggingHeader.value || draggingHeader.value.type !== 'group') return
  event.preventDefault()
  if (event?.dataTransfer) event.dataTransfer.dropEffect = 'move'
  dragOverHeader.value = { type: 'group', groupIdx }
}

const onGroupDrop = (targetGroupIdx, event) => {
  event.preventDefault()
  if (draggingHeader.value?.type === 'group') {
    moveHeaderGroupTo(draggingHeader.value.groupIdx, targetGroupIdx)
  }
  draggingHeader.value = null
  dragOverHeader.value = null
}

const onSubColDragStart = (groupIdx, subIdx, event) => {
  draggingHeader.value = { type: 'subcol', groupIdx, subIdx }
  if (event?.dataTransfer) {
    event.dataTransfer.effectAllowed = 'move'
    event.dataTransfer.setData('text/plain', `subcol:${groupIdx}:${subIdx}`)
  }
}

const onSubColDragOver = (groupIdx, subIdx, event) => {
  if (
    !draggingHeader.value ||
    draggingHeader.value.type !== 'subcol' ||
    draggingHeader.value.groupIdx !== groupIdx
  ) {
    return
  }
  event.preventDefault()
  if (event?.dataTransfer) event.dataTransfer.dropEffect = 'move'
  dragOverHeader.value = { type: 'subcol', groupIdx, subIdx }
}

const onSubColDrop = (groupIdx, targetSubIdx, event) => {
  event.preventDefault()
  if (draggingHeader.value?.type === 'subcol' && draggingHeader.value.groupIdx === groupIdx) {
    moveSubColumnTo(groupIdx, draggingHeader.value.subIdx, targetSubIdx)
  }
  draggingHeader.value = null
  dragOverHeader.value = null
}

const onHeaderDragEnd = () => {
  draggingHeader.value = null
  dragOverHeader.value = null
}

// Highlight cells sharing hovered teacher
const onCellEnter = (cell) => {
  if (!cell || !cell.subjects) {
    hoveredTeacherIds.value = []
    return
  }
  hoveredTeacherIds.value = cell.subjects.map((s) => s.teacher_id).filter(Boolean)
}

const onCellLeave = () => {
  hoveredTeacherIds.value = []
}

const isCellHighlightedByTeacher = (cell) => {
  if (!cell || !cell.subjects || hoveredTeacherIds.value.length === 0) return false
  return cell.subjects.some((s) => s.teacher_id && hoveredTeacherIds.value.includes(s.teacher_id))
}

// Live Cross-Time-Slot Teacher Conflict Audit (updates automatically even after manual cell swaps)
const liveCrossSlotAudit = computed(() => {
  const conflicts = []
  const conflictCellKeys = new Set()

  if (!scheduleData.value?.rows || !scheduleData.value?.columns) {
    return { conflicts, conflictCellKeys }
  }

  const tgPayload = buildTimeGroupsPayload()
  const gradeToSlot = new Map()
  const slotToTime = new Map()
  for (const tg of tgPayload) {
    slotToTime.set(tg.id, tg.time || tg.id)
    for (const gId of tg.grade_ids) {
      gradeToSlot.set(gId, tg.id)
    }
  }

  // Only meaningful if there are 2+ distinct time slots
  if (tgPayload.length < 2) {
    return { conflicts, conflictCellKeys }
  }

  scheduleData.value.rows.forEach((row, rIdx) => {
    const teacherMap = new Map() // teacher_id => { name, slots: Map<slotId, Array<{gradeId, subName}>> }

    for (const col of scheduleData.value.columns) {
      const gId = col.grade_id
      const cell = row.cells?.[String(gId)]
      if (!cell?.subjects?.length) continue
      const slotId = gradeToSlot.get(gId) || 'default'

      for (const sub of cell.subjects) {
        if (!sub.teacher_id) continue
        if (!teacherMap.has(sub.teacher_id)) {
          teacherMap.set(sub.teacher_id, {
            teacher_id: sub.teacher_id,
            teacher_name: sub.teacher_name || 'نەدیاریکراو',
            slots: new Map(),
          })
        }
        const entry = teacherMap.get(sub.teacher_id)
        if (!entry.slots.has(slotId)) {
          entry.slots.set(slotId, [])
        }
        entry.slots.get(slotId).push({ gradeId: gId, subName: sub.name })
      }
    }

    for (const entry of teacherMap.values()) {
      if (entry.slots.size > 1) {
        const parts = []
        for (const [sId, items] of entry.slots.entries()) {
          const timeLabel = toKurdishDigits(slotToTime.get(sId) || sId)
          const subNames = [...new Set(items.map((x) => x.subName))].join('، ')
          parts.push(`کاتژمێر ${timeLabel}: ${subNames}`)
          for (const item of items) {
            conflictCellKeys.add(`${rIdx}-${item.gradeId}`)
          }
        }
        conflicts.push({
          rowIndex: rIdx,
          day_name: row.day_name,
          formatted_date: row.formatted_date,
          teacher_id: entry.teacher_id,
          teacher_name: entry.teacher_name,
          details: parts.join('  |  '),
        })
      }
    }
  })

  return { conflicts, conflictCellKeys }
})

const liveSameSlotAudit = computed(() => {
  const conflicts = []
  const conflictCellKeys = new Set()

  if (!avoidTeacherSameSlot.value || !scheduleData.value?.rows || !scheduleData.value?.columns) {
    return { conflicts, conflictCellKeys }
  }

  const tgPayload = buildTimeGroupsPayload()
  const gradeToSlot = new Map()
  const slotToTime = new Map()
  for (const tg of tgPayload) {
    slotToTime.set(tg.id, tg.time || tg.id)
    for (const gId of tg.grade_ids) {
      gradeToSlot.set(gId, tg.id)
    }
  }

  scheduleData.value.rows.forEach((row, rIdx) => {
    const teacherSlotMap = new Map()

    for (const col of scheduleData.value.columns) {
      const gId = col.grade_id
      const cell = row.cells?.[String(gId)]
      if (!cell?.subjects?.length) continue
      const slotId = gradeToSlot.get(gId) || 'default'
      const gradeLabel = col.department_label ? `${col.stage_title} - ${col.department_label}` : col.stage_title

      for (const sub of cell.subjects) {
        if (!sub.teacher_id) continue
        const key = `${sub.teacher_id}::${slotId}`
        if (!teacherSlotMap.has(key)) {
          teacherSlotMap.set(key, {
            teacher_id: sub.teacher_id,
            teacher_name: sub.teacher_name || 'نەدیاریکراو',
            slotId,
            grades: new Map(),
          })
        }
        const entry = teacherSlotMap.get(key)
        if (!entry.grades.has(gId)) {
          entry.grades.set(gId, { label: gradeLabel, subs: [] })
        }
        entry.grades.get(gId).subs.push(sub.name)
      }
    }

    for (const entry of teacherSlotMap.values()) {
      if (entry.grades.size > 1) {
        const parts = []
        for (const [gId, info] of entry.grades.entries()) {
          conflictCellKeys.add(`${rIdx}-${gId}`)
          parts.push(`${info.label} (${[...new Set(info.subs)].join('، ')})`)
        }
        const timeLabel = toKurdishDigits(slotToTime.get(entry.slotId) || entry.slotId)
        conflicts.push({
          rowIndex: rIdx,
          day_name: row.day_name,
          formatted_date: row.formatted_date,
          teacher_id: entry.teacher_id,
          teacher_name: entry.teacher_name,
          details: `کاتژمێر ${timeLabel}: ${parts.join('  |  ')}`,
        })
      }
    }
  })

  return { conflicts, conflictCellKeys }
})

const liveLabCapacityAudit = computed(() => {
  const overflows = []
  const limit = Math.max(0, parseInt(maxLabsPerSlot.value) || 0)

  if (!isPracticalMode.value || limit <= 0 || !scheduleData.value?.rows || !scheduleData.value?.columns) {
    return { overflows }
  }

  const tgPayload = buildTimeGroupsPayload()
  const gradeToSlot = new Map()
  const slotToTime = new Map()
  for (const tg of tgPayload) {
    slotToTime.set(tg.id, tg.time || tg.id)
    for (const gId of tg.grade_ids) {
      gradeToSlot.set(gId, tg.id)
    }
  }

  scheduleData.value.rows.forEach((row, rIdx) => {
    const slotCount = new Map()
    for (const col of scheduleData.value.columns) {
      const gId = col.grade_id
      const cell = row.cells?.[String(gId)]
      if (!cell?.subjects?.length) continue
      const slotId = gradeToSlot.get(gId) || 'default'
      slotCount.set(slotId, (slotCount.get(slotId) || 0) + 1)
    }
    for (const [sId, count] of slotCount.entries()) {
      if (count > limit) {
        overflows.push({
          rowIndex: rIdx,
          day_name: row.day_name,
          formatted_date: row.formatted_date,
          timeLabel: toKurdishDigits(slotToTime.get(sId) || sId),
          count,
          limit,
        })
      }
    }
  })

  return { overflows }
})

const isCellInCrossSlotConflict = (rowIndex, gradeId) => {
  const key = `${rowIndex}-${gradeId}`
  return (
    liveCrossSlotAudit.value.conflictCellKeys.has(key) ||
    liveSameSlotAudit.value.conflictCellKeys.has(key)
  )
}

// =========================================================================
// PRACTICAL GRID (عەمەلی وەرزی یەکەم.docx): Interactive Swap, Time/Lab Edit & Live Audit
// =========================================================================
const isPracticalGrid = computed(() => scheduleData.value?.layout === 'practical_grid')
const selectedPracticalCell = ref(null) // { rowIndex, colKey }
const editingPracticalCell = ref(null) // { rowIndex, colKey, colLabel, dayLabel, subjectName, time, lab }

const PRACTICAL_SUBJECT_SHORT_NAMES = {
  'file management (windows)': 'Windows',
  'basic concepts of it': 'ICT',
  'cybersecurity & os fundamentals': 'OS',
  'word processing': 'Word',
  'databases (ms access)': 'Access',
  'multimedia & digital imaging': 'Adobe',
  'presentation (ms power point)': 'PowerPoint',
  'presentation (ms powerpoint)': 'PowerPoint',
  'spreadsheet (ms excel)': 'Excel',
  'ccna1 ccna2': 'CCNA 1&2',
  'ccna 1 ccna 2': 'CCNA 1&2',
  'web concept i (html)': 'HTML',
  'web concept 1 (html)': 'HTML',
  'workstation administration': 'Workstation',
  'algorithms & foundation of pro': 'V.B',
  'algorithms & foundation of programming': 'V.B',
  'database administration': 'D.B.A',
  'mobile app development': 'Mobile App.',
  'communication & information': 'Commu.',
}

const formatPracticalSubjectName = (name) => {
  const normalized = String(name || '').trim().replace(/\s+/g, ' ')
  if (!normalized) return ''
  return PRACTICAL_SUBJECT_SHORT_NAMES[normalized.toLowerCase()] || normalized
}

const formatPracticalRowDate = (row) => {
  if (row?.date && /^\d{4}-\d{2}-\d{2}/.test(String(row.date))) {
    const [, m, d] = String(row.date).slice(0, 10).split('-')
    return `${parseInt(d, 10)}/${parseInt(m, 10)}`
  }
  return String(row?.formatted_date || '')
    .replace(/[٠-٩]/g, (ch) => String(ch.charCodeAt(0) - 0x0660))
    .replace(/(^|\/)0+(\d)/g, '$1$2')
}

const livePracticalGridAudit = computed(() => {
  const labCollisions = []
  const teacherCollisions = []
  const crossSlotTeachers = []
  const conflictKeys = new Set()

  if (!isPracticalGrid.value || !scheduleData.value?.rows || !scheduleData.value?.columns) {
    return { labCollisions, teacherCollisions, crossSlotTeachers, conflictKeys }
  }

  scheduleData.value.rows.forEach((row, rIdx) => {
    const labUsage = new Map() // `${time}|${lab}` -> [{ colKey, label, subjectName }]
    const teacherUsage = new Map() // `${time}|${teacherId}` -> Map(subjectId -> [{ colKey, label, subjectName, teacherName }])
    const teacherDaySlots = new Map() // teacherId -> { teacherName, slots: Map(time -> [label: subject]) }

    for (const col of scheduleData.value.columns) {
      const cell = row.cells?.[col.col_key]
      if (!cell || !cell.subject_name) continue
      const time = (cell.time || '').trim()
      const lab = (cell.lab || '').trim()
      const label = `${col.stage_title} (${col.sub_label})`

      if (time && lab) {
        const lKey = `${time}|${lab}`
        if (!labUsage.has(lKey)) labUsage.set(lKey, [])
        labUsage.get(lKey).push({
          colKey: col.col_key,
          label,
          subjectName: cell.subject_name,
          sharedLab: !!cell.shared_lab,
          groupKey: cell.sync_group_id
            ? `sync::${cell.sync_group_id}`
            : `sub::${(cell.subject_name || '').trim().toLowerCase()}`,
        })
      }

      if (time && cell.teacher_id) {
        const tKey = `${time}|${cell.teacher_id}`
        if (!teacherUsage.has(tKey)) teacherUsage.set(tKey, new Map())
        const subjMap = teacherUsage.get(tKey)
        const sId = cell.sync_group_id
          ? `sync::${cell.sync_group_id}`
          : ((cell.subject_name || '').trim().toLowerCase() || String(cell.subject_id || ''))
        if (!subjMap.has(sId)) subjMap.set(sId, [])
        subjMap.get(sId).push({
          colKey: col.col_key,
          label,
          subjectName: cell.subject_name,
          teacherName: cell.teacher_name || 'مامۆستا',
        })

        const tIdStr = String(cell.teacher_id)
        if (!teacherDaySlots.has(tIdStr)) {
          teacherDaySlots.set(tIdStr, {
            teacherName: cell.teacher_name || 'مامۆستا',
            slots: new Map(),
          })
        }
        const daySlotMap = teacherDaySlots.get(tIdStr).slots
        if (!daySlotMap.has(time)) daySlotMap.set(time, [])
        daySlotMap.get(time).push(`${label}: ${cell.subject_name}`)
      }
    }

    for (const [lKey, items] of labUsage.entries()) {
      if (items.length > 1) {
        const allIntentionalShared = items.every(
          (it) => it.sharedLab && it.groupKey === items[0].groupKey
        )
        if (allIntentionalShared) continue
        const [time, lab] = lKey.split('|')
        items.forEach((it) => conflictKeys.add(`${rIdx}-${it.colKey}`))
        labCollisions.push({
          rowIndex: rIdx,
          dayLabel: `${formatPracticalRowDate(row)} ${row.day_name}`,
          time,
          lab,
          details: items.map((it) => `${it.label}: ${it.subjectName}`).join('  |  '),
        })
      }
    }

    for (const [tKey, subjMap] of teacherUsage.entries()) {
      if (subjMap.size > 1) {
        const [time] = tKey.split('|')
        const allItems = Array.from(subjMap.values()).flat()
        allItems.forEach((it) => conflictKeys.add(`${rIdx}-${it.colKey}`))
        teacherCollisions.push({
          rowIndex: rIdx,
          dayLabel: `${formatPracticalRowDate(row)} ${row.day_name}`,
          time,
          teacherName: allItems[0]?.teacherName || 'مامۆستا',
          details: allItems.map((it) => `${it.label}: ${it.subjectName}`).join('  |  '),
        })
      }
    }

    for (const info of teacherDaySlots.values()) {
      if (info.slots.size > 1) {
        crossSlotTeachers.push({
          rowIndex: rIdx,
          dayLabel: `${formatPracticalRowDate(row)} ${row.day_name}`,
          teacherName: info.teacherName,
          details: Array.from(info.slots.entries())
            .map(([t, list]) => `${t} (${list.join('، ')})`)
            .join('  |  '),
        })
      }
    }
  })

  return { labCollisions, teacherCollisions, crossSlotTeachers, conflictKeys }
})

const isPracticalCellInConflict = (rowIndex, colKey) =>
  livePracticalGridAudit.value.conflictKeys.has(`${rowIndex}-${colKey}`)

const handlePracticalCellClick = (rowIndex, colKey) => {
  if (!isPracticalGrid.value || !scheduleData.value?.rows) return

  if (!selectedPracticalCell.value) {
    const cell = scheduleData.value.rows[rowIndex]?.cells?.[colKey]
    if (!cell?.subject_name) {
      toast.info('تکایە سەرەتا خانەیەکی پڕ لە وانە هەڵبژێرە بۆ گواستنەوە یان ئاڵوگۆڕکردن')
      return
    }
    selectedPracticalCell.value = { rowIndex, colKey }
    return
  }

  const prev = selectedPracticalCell.value
  if (prev.rowIndex === rowIndex && prev.colKey === colKey) {
    selectedPracticalCell.value = null
    return
  }

  if (prev.colKey !== colKey) {
    toast.warning('تەنها دەتوانیت وانەکان لە ناو هەمان ستوونی گرووپدا بگوازیتەوە یان ئاڵوگۆڕ بکەیت')
    selectedPracticalCell.value = null
    return
  }

  const rowA = scheduleData.value.rows[prev.rowIndex]
  const rowB = scheduleData.value.rows[rowIndex]
  const temp = rowA.cells[colKey] || null
  rowA.cells[colKey] = rowB.cells[colKey] || null
  rowB.cells[colKey] = temp
  selectedPracticalCell.value = null
  toast.success('شوێنی تاقیکردنەوەی پراکتیکی گۆڕدرا')
}

const openPracticalCellEditor = (rowIndex, colKey) => {
  if (!isPracticalGrid.value || !scheduleData.value?.rows) return
  const row = scheduleData.value.rows[rowIndex]
  const cell = row?.cells?.[colKey]
  if (!cell?.subject_name) return
  const col = scheduleData.value.columns?.find((c) => c.col_key === colKey)
  editingPracticalCell.value = {
    rowIndex,
    colKey,
    colLabel: col ? `${col.stage_title} — ${col.sub_label}` : colKey,
    dayLabel: `${row.formatted_date || ''} ${row.day_name || ''}`.trim(),
    subjectName: cell.subject_name,
    time: cell.time || '',
    lab: cell.lab || '',
  }
}

const savePracticalCellEditor = () => {
  const ed = editingPracticalCell.value
  if (!ed || !scheduleData.value?.rows) return
  const cell = scheduleData.value.rows[ed.rowIndex]?.cells?.[ed.colKey]
  if (cell) {
    cell.time = ed.time.trim()
    cell.lab = ed.lab.trim()
  }
  editingPracticalCell.value = null
  toast.success('کات و تاقیگەی خانەکە نوێکرایەوە')
}

// Save or Update Schedule
const saveSchedule = async (options = {}) => {
  const silent = options?.silent === true
  if (!scheduleData.value) {
    toast.warning('سەرەتا خشتەکە دروست بکە')
    return
  }

  // Ensure latest proctoring sector names & per-sector grade exclusions are synced as plain objects
  syncProctoringOverrides()

  isSaving.value = true
  const payload = {
    institute_name: instituteName.value,
    title: title.value,
    start_date: startDate.value,
    end_date: endDate.value,
    config: {
      exam_type: examType.value,
      shift: activeShift.value,
      excluded_dates: excludedDates.value,
      use_kurdish_digits: useKurdishDigits.value,
      selected_grade_ids: selectedGradeIds.value,
      excluded_subject_ids: excludedSubjectIds.value,
      pairs: pairs.value,
      sync_same_teacher_same_subject: syncSameTeacherSameSubject.value,
      sync_stage_one_common: syncStageOneCommon.value,
      sync_same_teacher_all: syncSameTeacherAll.value,
      avoid_teacher_other_time_slot: avoidTeacherOtherTimeSlot.value,
      avoid_teacher_same_slot: avoidTeacherSameSlot.value,
      max_labs_per_slot: Math.max(0, parseInt(maxLabsPerSlot.value) || 0),
      practical_time_slots: practicalTimeSlots.value.filter((t) => t.trim() !== ''),
      practical_labs: practicalLabs.value.filter((l) => l.trim() !== ''),
      max_groups_per_teacher_slot: Math.max(1, Math.min(6, parseInt(maxGroupsPerTeacherSlot.value) || 2)),
      practical_grade_groups: practicalGradeGroups.value,
      practical_sync_groups: practicalSyncGroups.value,
      practical_lab_rules: practicalLabRules.value,
      subject_rules: subjectRules.value,
      notes: notes.value,
      time_notes: timeNotes.value,
      time_groups: buildTimeGroupsPayload(),
    },
    schedule_data: {
      ...scheduleData.value,
      exam_type: examType.value,
    },
  }

  try {
    if (activeScheduleId.value) {
      const { data } = await axios.put(route('exam-schedule.update', activeScheduleId.value), payload)
      const idx = savedSchedules.value.findIndex((s) => s.id === activeScheduleId.value)
      if (idx > -1) savedSchedules.value[idx] = data.schedule
      if (!silent) toast.success(data.message)
    } else {
      const { data } = await axios.post(route('exam-schedule.store'), payload)
      savedSchedules.value.unshift(data.schedule)
      activeScheduleId.value = data.schedule.id
      if (!silent) toast.success(data.message)
    }
    captureSnapshot()
  } catch (err) {
    toast.error(err.response?.data?.message || 'هەڵە لە پاشەکەوتکردندا')
  } finally {
    isSaving.value = false
  }
}

// Load a saved schedule
const loadSchedule = (sched) => {
  const cfg = sched.config || {}
  const loadedExamType = getScheduleExamType(sched)
  if (loadedExamType !== examType.value) {
    examType.value = loadedExamType
  }
  if (cfg.shift && cfg.shift !== activeShift.value) {
    activeShift.value = cfg.shift
  }

  activeScheduleId.value = sched.id
  instituteName.value = sched.institute_name
  title.value = sched.title
  startDate.value = sched.start_date
  endDate.value = sched.end_date

  excludedDates.value = cfg.excluded_dates || []
  useKurdishDigits.value = cfg.use_kurdish_digits ?? true
  const validGradeIds = new Set(props.grades.map((g) => g.id))
  if (cfg.selected_grade_ids?.length) {
    selectedGradeIds.value = cfg.selected_grade_ids.filter((id) => validGradeIds.has(id))
  }
  excludedSubjectIds.value = cfg.excluded_subject_ids || []
  pairs.value = cfg.pairs || []
  syncSameTeacherSameSubject.value = cfg.sync_same_teacher_same_subject ?? loadedExamType !== 'practical'
  syncStageOneCommon.value = cfg.sync_stage_one_common ?? loadedExamType !== 'practical'
  syncSameTeacherAll.value = cfg.sync_same_teacher_all ?? false
  avoidTeacherOtherTimeSlot.value = cfg.avoid_teacher_other_time_slot ?? true
  avoidTeacherSameSlot.value = cfg.avoid_teacher_same_slot ?? loadedExamType === 'practical'
  maxLabsPerSlot.value = cfg.max_labs_per_slot ?? 0
  practicalTimeSlots.value = cfg.practical_time_slots?.length
    ? [...cfg.practical_time_slots]
    : sched.schedule_data?.practical_time_slots?.length
      ? [...sched.schedule_data.practical_time_slots]
      : getDefaultPracticalTimeSlots(activeShift.value)
  practicalLabs.value = cfg.practical_labs?.length
    ? [...cfg.practical_labs]
    : sched.schedule_data?.practical_labs?.length
      ? [...sched.schedule_data.practical_labs]
      : [...(props.defaults.practical_labs || ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6'])]
  maxGroupsPerTeacherSlot.value =
    cfg.max_groups_per_teacher_slot ?? sched.schedule_data?.max_groups_per_teacher_slot ?? 2
  practicalGradeGroups.value = {
    ...buildDefaultPracticalGradeGroups(),
    ...(cfg.practical_grade_groups || sched.schedule_data?.practical_grade_groups || {}),
  }
  practicalSyncGroups.value = cloneDeep(
    cfg.practical_sync_groups || sched.schedule_data?.practical_sync_groups || []
  )
  practicalLabRules.value = cloneDeep(
    cfg.practical_lab_rules || sched.schedule_data?.practical_lab_rules || []
  )
  subjectRules.value = cfg.subject_rules ? JSON.parse(JSON.stringify(cfg.subject_rules)) : []
  notes.value = cfg.notes || sched.schedule_data?.notes || getDefaultNotes(loadedExamType)
  timeNotes.value = cfg.time_notes || sched.schedule_data?.time_notes || []
  timeGroups.value =
    cfg.time_groups?.length
      ? JSON.parse(JSON.stringify(cfg.time_groups))
      : sched.schedule_data?.time_groups?.length
        ? JSON.parse(JSON.stringify(sched.schedule_data.time_groups))
        : buildDefaultTimeGroups(activeShift.value, loadedExamType)

  scheduleData.value = JSON.parse(JSON.stringify(sched.schedule_data))

  // Restore saved proctoring if present
  if (scheduleData.value?.proctoring) {
    proctoringData.value = scheduleData.value.proctoring
    const pCfg = proctoringData.value.config || {}
    proctoringSectorsCount.value = pCfg.sectors_count ?? 10
    proctoringProctorsPerSector.value = pCfg.proctors_per_sector ?? 1
    proctoringAddHonorific.value = pCfg.add_honorific_prefix ?? true
    proctoringAvoidCommittee.value = pCfg.avoid_committee ?? true
    proctoringAvoidSameDayOtherSlot.value = pCfg.avoid_same_day_other_slot ?? true
    proctoringAllowOtherSlotOnExamDay.value = pCfg.allow_proctoring_other_slot_on_exam_day ?? true
    const validTeacherIds = new Set(props.teachers.map((t) => t.id))
    committeeTeacherIds.value = (pCfg.committee_teacher_ids || []).filter((id) => validTeacherIds.has(id))
    excludedTeacherIds.value = (pCfg.excluded_teacher_ids || []).filter((id) => validTeacherIds.has(id))
    proctoringNotes.value = pCfg.notes || proctoringData.value.notes || [...(props.defaults.proctoring_notes || [])]
    const savedNames = normalizeSectorNames(proctoringData.value.sector_names)
    proctoringSectorNames.value =
      Object.keys(savedNames).length > 0 ? savedNames : { ...(props.roomSummary?.sector_names || {}) }
    proctoringSectorExcludedGrades.value = normalizeSectorExcludedGrades(proctoringData.value.sector_excluded_grades)
    proctoringSectorIncludedGrades.value = normalizeSectorExcludedGrades(proctoringData.value.sector_included_grades)
    proctoringStats.value = proctoringData.value.teacher_summary
      ? { teacher_summary: proctoringData.value.teacher_summary }
      : null
    showProctoringConfig.value = false
  } else {
    proctoringData.value = null
    proctoringSectorNames.value = { ...(props.roomSummary?.sector_names || {}) }
    proctoringSectorExcludedGrades.value = {}
    proctoringSectorIncludedGrades.value = {}
    proctoringStats.value = null
    showProctoringConfig.value = true
  }
  proctoringWarnings.value = []
  activeProctoringSlotIdx.value = 0

  warnings.value = []
  stats.value = null
  showConfigPanel.value = false
  selectedCells.value = []
  captureSnapshot()
}

// Start fresh schedule
const startNewSchedule = () => {
  activeScheduleId.value = null
  instituteName.value = props.defaults.institute_name || 'پەیمانگەی ڕانیەی ناحکومی'
  title.value = getDefaultTitle(activeShift.value, examType.value)
  startDate.value = props.defaults.start_date || ''
  endDate.value = props.defaults.end_date || ''
  excludedDates.value = []
  pairs.value = []
  subjectRules.value = []
  excludedSubjectIds.value = []
  const eligibleShiftGrades = shiftGrades.value.filter((g) => getEligibleSubjects(g).length > 0)
  selectedGradeIds.value = eligibleShiftGrades.map((g) => g.id)
  activeGradeInspectId.value = eligibleShiftGrades[0]?.id ?? shiftGrades.value[0]?.id ?? null
  timeGroups.value = buildDefaultTimeGroups(activeShift.value, examType.value)
  practicalTimeSlots.value = getDefaultPracticalTimeSlots(activeShift.value)
  practicalLabs.value = [...(props.defaults.practical_labs || ['Lab 1', 'Lab 2', 'Lab 3', 'Lab 4', 'Lab 5', 'Lab 6'])]
  maxGroupsPerTeacherSlot.value = 2
  practicalGradeGroups.value = buildDefaultPracticalGradeGroups()
  practicalSyncGroups.value = []
  practicalLabRules.value = []
  labRuleSubjectKey.value = ''
  labRuleSelectedLabs.value = []
  syncDraftGradeId.value = ''
  syncDraftSubjectId.value = ''
  syncDraftGroups.value = []
  syncDraftBundleItems.value = []
  selectedPracticalCell.value = null
  editingPracticalCell.value = null
  notes.value = getDefaultNotes(examType.value)
  proctoringSectorsCount.value = props.roomSummary?.sectors_count || 10
  proctoringSectorNames.value = { ...(props.roomSummary?.sector_names || {}) }
  proctoringSectorExcludedGrades.value = {}
  proctoringSectorIncludedGrades.value = {}
  timeNotes.value = []
  scheduleData.value = null
  proctoringData.value = null
  proctoringWarnings.value = []
  proctoringStats.value = null
  showProctoringConfig.value = true
  warnings.value = []
  stats.value = null
  showConfigPanel.value = true
  savedSnapshot.value = null
  activeTab.value = 'dates'
}

// Delete saved schedule modal state & handlers
const showDeleteModal = ref(false)
const scheduleToDelete = ref(null)
const isDeleting = ref(false)

const openDeleteModal = (sched) => {
  scheduleToDelete.value = sched
  showDeleteModal.value = true
}

const closeDeleteModal = () => {
  if (isDeleting.value) return
  showDeleteModal.value = false
  scheduleToDelete.value = null
}

const confirmDeleteSchedule = async () => {
  if (!scheduleToDelete.value || isDeleting.value) return
  const sched = scheduleToDelete.value
  isDeleting.value = true
  try {
    await axios.delete(route('exam-schedule.destroy', sched.id))
    savedSchedules.value = savedSchedules.value.filter((s) => s.id !== sched.id)
    if (activeScheduleId.value === sched.id) {
      startNewSchedule()
    }
    showDeleteModal.value = false
    scheduleToDelete.value = null
    toast.success('خشتەکە بە سەرکەوتوویی سڕایەوە')
  } catch {
    toast.error('هەڵە لە سڕینەوەدا')
  } finally {
    isDeleting.value = false
  }
}

const openPrint = () => {
  if (!activeScheduleId.value) {
    toast.info('تکایە سەرەتا خشتەکە پاشەکەوت بکە پاشان پرێنتی بکە')
    return
  }
  window.open(route('exam-schedule.print', activeScheduleId.value), '_blank')
}

const downloadWord = () => {
  if (!activeScheduleId.value) {
    toast.info('تکایە سەرەتا خشتەکە پاشەکەوت بکە پاشان بە وۆرد دایبگرە')
    return
  }
  window.location.href = route('exam-schedule.word', activeScheduleId.value)
}

// ==================== PROCTORING (چاودێری مامۆستایان) ====================
const filteredTeachersForProctoring = computed(() => {
  const q = teacherSearchQuery.value.trim().toLowerCase()
  if (!q) return props.teachers
  return props.teachers.filter(
    (t) => t.name.toLowerCase().includes(q) || (t.display_name && t.display_name.toLowerCase().includes(q))
  )
})

const regularTeachersCount = computed(() =>
  props.teachers.filter(
    (t) => !committeeTeacherIds.value.includes(t.id) && !excludedTeacherIds.value.includes(t.id)
  ).length
)

const toggleCommitteeTeacher = (tId) => {
  const idx = committeeTeacherIds.value.indexOf(tId)
  if (idx > -1) {
    committeeTeacherIds.value.splice(idx, 1)
  } else {
    committeeTeacherIds.value.push(tId)
    excludedTeacherIds.value = excludedTeacherIds.value.filter((id) => id !== tId)
  }
}

const toggleExcludedTeacher = (tId) => {
  const idx = excludedTeacherIds.value.indexOf(tId)
  if (idx > -1) {
    excludedTeacherIds.value.splice(idx, 1)
  } else {
    excludedTeacherIds.value.push(tId)
    committeeTeacherIds.value = committeeTeacherIds.value.filter((id) => id !== tId)
  }
}

const addProctoringNote = () => proctoringNotes.value.push('')
const removeProctoringNote = (idx) => proctoringNotes.value.splice(idx, 1)

watch(
  proctoringNotes,
  () => {
    if (proctoringData.value) {
      proctoringData.value.notes = proctoringNotes.value.filter((n) => n.trim() !== '')
      if (scheduleData.value) {
        scheduleData.value.proctoring = proctoringData.value
      }
    }
  },
  { deep: true }
)

const generateProctoring = async (shuffle = false) => {
  if (!scheduleData.value) {
    toast.warning('سەرەتا خشتەی تاقیکردنەوەکان دروست بکە')
    return
  }

  isGeneratingProctoring.value = true
  selectedProctorCell.value = null
  selectedPracticalProctorCell.value = null

  try {
    const { data } = await axios.post(route('exam-schedule.proctoring.generate'), {
      schedule_data: scheduleData.value,
      sectors_count: proctoringSectorsCount.value,
      proctors_per_sector: proctoringProctorsPerSector.value,
      add_honorific_prefix: proctoringAddHonorific.value,
      avoid_committee: proctoringAvoidCommittee.value,
      avoid_same_day_other_slot: proctoringAvoidSameDayOtherSlot.value,
      allow_proctoring_other_slot_on_exam_day: proctoringAllowOtherSlotOnExamDay.value,
      use_kurdish_digits: useKurdishDigits.value,
      committee_teacher_ids: committeeTeacherIds.value,
      excluded_teacher_ids: excludedTeacherIds.value,
      notes: proctoringNotes.value.filter((n) => n.trim() !== ''),
      shuffle,
    })

    proctoringData.value = {
      ...data.proctoring_data,
      sector_names: normalizeSectorNames(proctoringSectorNames.value),
      sector_excluded_grades: normalizeSectorExcludedGrades(proctoringSectorExcludedGrades.value),
      sector_included_grades: normalizeSectorExcludedGrades(proctoringSectorIncludedGrades.value),
    }
    proctoringWarnings.value = data.warnings || []
    proctoringStats.value = data.stats || null
    activeProctoringSlotIdx.value = 0
    showProctoringConfig.value = false

    // Attach to scheduleData so saving persists both exam schedule + proctoring
    scheduleData.value.proctoring = proctoringData.value

    if (proctoringWarnings.value.length > 0) {
      toast.warning(data.message)
    } else {
      toast.success(data.message)
    }
  } catch (err) {
    toast.error(err.response?.data?.message || 'هەڵەیەک ڕوویدا لە دروستکردنی خشتەی چاودێریدا')
  } finally {
    isGeneratingProctoring.value = false
  }
}

const activeProctoringTable = computed(() => {
  if (!proctoringData.value?.tables?.length) return null
  return proctoringData.value.tables[activeProctoringSlotIdx.value] || proctoringData.value.tables[0]
})

const isPracticalProctoring = computed(
  () => proctoringData.value?.layout === 'practical_proctoring' && Boolean(proctoringData.value?.rows?.length)
)

const hasProctoringSchedule = computed(() =>
  Boolean(proctoringData.value?.tables?.length || isPracticalProctoring.value)
)

const practicalLabsInSchedule = computed(() => {
  const seen = new Set()
  const ordered = []
  for (const row of scheduleData.value?.rows || []) {
    for (const cell of Object.values(row.cells || {})) {
      const lab = String(cell?.lab || '').trim()
      if (lab && !seen.has(lab)) {
        seen.add(lab)
        ordered.push(lab)
      }
    }
  }
  if (ordered.length > 0) return ordered
  return scheduleData.value?.practical_labs?.length ? scheduleData.value.practical_labs : practicalLabs.value
})

const practicalProctoringTitleParts = computed(() => {
  let rawTitle = String(title.value || 'خشتەی چاودێری تاقیکردنەوەی پراکتیکی').trim()
  if (!rawTitle.includes('چاودێری')) {
    if (rawTitle.includes('خشتەی تاقیکردنەوەی')) {
      rawTitle = rawTitle.replace('خشتەی تاقیکردنەوەی', 'خشتەی چاودێری تاقیکردنەوەی')
    } else if (rawTitle.includes('خشتەی')) {
      rawTitle = rawTitle.replace('خشتەی', 'خشتەی چاودێری')
    } else {
      rawTitle = `خشتەی چاودێری ${rawTitle}`
    }
  }
  const idx = rawTitle.indexOf('چاودێری')
  if (idx === -1) {
    return { before: rawTitle, highlight: '', after: '' }
  }
  return {
    before: rawTitle.slice(0, idx),
    highlight: 'چاودێری',
    after: rawTitle.slice(idx + 'چاودێری'.length),
  }
})

const selectedPracticalProctorCell = ref(null)

const getPracticalHelperSpans = (row, columns) => {
  const spans = []
  const cols = columns || []
  let i = 0
  while (i < cols.length) {
    const colKey = cols[i].col_key
    const cell = row?.cells?.[colKey] || null
    const helperName = String(cell?.helper_name || '').trim()
    const helperId = cell?.helper_id ?? null
    const helperRawName = cell?.helper_raw_name || helperName
    const time = String(cell?.time || '').trim()

    let colspan = 1
    if (helperName !== '') {
      while (i + colspan < cols.length) {
        const nextCell = row?.cells?.[cols[i + colspan].col_key] || null
        const nextHelper = String(nextCell?.helper_name || '').trim()
        const nextTime = String(nextCell?.time || '').trim()
        if (nextHelper === helperName && nextTime === time) {
          colspan++
        } else {
          break
        }
      }
    }

    spans.push({
      key: `${colKey}-${colspan}`,
      colspan,
      helper_id: helperId,
      helper_name: helperName,
      helper_raw_name: helperRawName,
    })
    i += colspan
  }
  return spans
}

const handlePracticalProctorCellClick = (rowIdx, colKey) => {
  const row = proctoringData.value?.rows?.[rowIdx]
  const cell = row?.cells?.[colKey]
  if (!cell?.proctor_name || !cell?.time || !cell?.lab) return

  if (!selectedPracticalProctorCell.value) {
    selectedPracticalProctorCell.value = { rowIdx, colKey, time: cell.time, lab: cell.lab }
    return
  }

  const sel = selectedPracticalProctorCell.value
  if (sel.rowIdx === rowIdx && sel.colKey === colKey) {
    selectedPracticalProctorCell.value = null
    return
  }

  // Only swap within the same day and same time slot (so teacher & exam-owner constraints stay clean)
  if (sel.rowIdx !== rowIdx || sel.time !== cell.time || sel.lab === cell.lab) {
    selectedPracticalProctorCell.value = { rowIdx, colKey, time: cell.time, lab: cell.lab }
    return
  }

  const fromCell = row.cells?.[sel.colKey]
  if (!fromCell?.proctor_name) {
    selectedPracticalProctorCell.value = null
    return
  }

  const proctorA = {
    proctor_id: fromCell.proctor_id,
    proctor_name: fromCell.proctor_name,
    proctor_raw_name: fromCell.proctor_raw_name,
    proctor_is_committee: fromCell.proctor_is_committee,
  }
  const proctorB = {
    proctor_id: cell.proctor_id,
    proctor_name: cell.proctor_name,
    proctor_raw_name: cell.proctor_raw_name,
    proctor_is_committee: cell.proctor_is_committee,
  }

  // Update every column sharing (time, labA) or (time, labB) so shared halls stay in sync
  for (const c of Object.values(row.cells || {})) {
    if (!c || c.time !== cell.time) continue
    if (c.lab === sel.lab) {
      Object.assign(c, proctorB)
    } else if (c.lab === cell.lab) {
      Object.assign(c, proctorA)
    }
  }

  selectedPracticalProctorCell.value = null
  if (scheduleData.value) {
    scheduleData.value.proctoring = proctoringData.value
  }
  toast.info('چاودێری تاقیگەکان لەم کاتەدا گۆڕدرا')
}

const getProctorCellEntries = (table, sectorNum, date) => {
  if (!table?.grid) return []
  return table.grid[sectorNum]?.[date] || table.grid[String(sectorNum)]?.[date] || []
}

const formatShortProctorName = (name) => {
  const trimmed = String(name || '').trim()
  if (!trimmed) return ''
  let prefix = ''
  let rest = trimmed
  const match = trimmed.match(/^(م\.|د\.|پ\.|م\s+|د\s+)\s*(.+)$/)
  if (match) {
    const rawPrefix = match[1].trim()
    prefix = rawPrefix.endsWith('.') ? rawPrefix : `${rawPrefix}.`
    rest = match[2].trim()
  }
  const firstName = rest.split(/\s+/)[0] || rest
  return `${prefix}${firstName}`
}

const handleProctorCellClick = (tableIdx, sectorNum, date) => {
  if (!proctoringData.value?.tables?.[tableIdx]) return
  const table = proctoringData.value.tables[tableIdx]

  if (!selectedProctorCell.value) {
    selectedProctorCell.value = { tableIdx, sectorNum, date }
    return
  }

  // Same cell -> deselect
  if (
    selectedProctorCell.value.tableIdx === tableIdx &&
    selectedProctorCell.value.sectorNum === sectorNum &&
    selectedProctorCell.value.date === date
  ) {
    selectedProctorCell.value = null
    return
  }

  // Must be same table & same day to swap sectors safely without breaking exam-owner or duplicate rules
  if (selectedProctorCell.value.tableIdx !== tableIdx || selectedProctorCell.value.date !== date) {
    selectedProctorCell.value = { tableIdx, sectorNum, date }
    return
  }

  const fromSec = selectedProctorCell.value.sectorNum
  const keyA = table.grid[fromSec] !== undefined ? fromSec : String(fromSec)
  const keyB = table.grid[sectorNum] !== undefined ? sectorNum : String(sectorNum)

  const temp = table.grid[keyA][date]
  table.grid[keyA][date] = table.grid[keyB][date]
  table.grid[keyB][date] = temp
  selectedProctorCell.value = null

  if (scheduleData.value) {
    scheduleData.value.proctoring = proctoringData.value
  }
  toast.info('کەرتی مامۆستاکان لەم ڕۆژەدا گۆڕدرا')
}

const isProctorCellHighlighted = (entries) => {
  if (!hoveredProctorTeacherId.value || !entries?.length) return false
  return entries.some((e) => e.teacher_id === hoveredProctorTeacherId.value)
}

const openProctoringPrint = async () => {
  if (!proctoringData.value) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  if (!activeScheduleId.value) {
    toast.info('تکایە سەرەتا خشتەکە پاشەکەوت بکە پاشان پرێنتی چاودێری بکە')
    return
  }
  await saveSchedule({ silent: true })
  window.open(route('exam-schedule.proctoring.print', activeScheduleId.value), '_blank')
}

const downloadProctoringWord = async () => {
  if (!proctoringData.value) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  if (!activeScheduleId.value) {
    toast.info('تکایە سەرەتا خشتەکە پاشەکەوت بکە پاشان بە وۆرد دایبگرە')
    return
  }
  await saveSchedule({ silent: true })
  window.location.href = route('exam-schedule.proctoring.word', activeScheduleId.value)
}

// Always normalize PHP-decoded JSON maps (PHP turns empty `{}` into `[]`, which breaks JS JSON.stringify on string keys!)
const normalizeSectorNames = (raw) => {
  const result = {}
  if (!raw || typeof raw !== 'object') return result
  if (Array.isArray(raw)) {
    raw.forEach((v, i) => {
      if (typeof v === 'string' && v.trim() !== '') {
        result[String(i)] = v
      }
    })
    return result
  }
  for (const [k, v] of Object.entries(raw)) {
    if (typeof v === 'string' && v.trim() !== '') {
      result[String(k)] = v
    }
  }
  return result
}

const normalizeSectorExcludedGrades = (raw) => {
  const result = {}
  if (!raw || typeof raw !== 'object') return result
  const slotEntries = Array.isArray(raw)
    ? Object.entries(raw)
    : Object.entries(raw)
  for (const [slotKey, sectorMap] of slotEntries) {
    if (!sectorMap || typeof sectorMap !== 'object') continue
    const cleanSectors = {}
    for (const [secKey, gradeList] of Object.entries(sectorMap)) {
      if (!Array.isArray(gradeList)) continue
      const nums = [...new Set(gradeList.map(Number).filter((n) => !Number.isNaN(n)))]
      if (nums.length > 0) {
        cleanSectors[String(secKey)] = nums
      }
    }
    if (Object.keys(cleanSectors).length > 0) {
      result[String(slotKey)] = cleanSectors
    }
  }
  return result
}

const syncProctoringOverrides = () => {
  if (!proctoringData.value) return
  proctoringData.value.sector_names = normalizeSectorNames(proctoringSectorNames.value)
  proctoringData.value.sector_excluded_grades = normalizeSectorExcludedGrades(proctoringSectorExcludedGrades.value)
  proctoringData.value.sector_included_grades = normalizeSectorExcludedGrades(proctoringSectorIncludedGrades.value)
  if (scheduleData.value) {
    scheduleData.value.proctoring = proctoringData.value
  }
}

watch(
  proctoringSectorNames,
  () => {
    syncProctoringOverrides()
  },
  { deep: true }
)

watch(
  proctoringSectorExcludedGrades,
  () => {
    syncProctoringOverrides()
  },
  { deep: true }
)

watch(
  proctoringSectorIncludedGrades,
  () => {
    syncProctoringOverrides()
  },
  { deep: true }
)

const formatShortGradeTag = (col) => {
  if (!col) return '—'
  const text = `${col.stage_title || ''} ${col.class_name || ''}`
  let stageNum = ''
  if (text.includes('یەکەم') || /\b1\b|١/.test(text)) stageNum = '١'
  else if (text.includes('دووەم') || /\b2\b|٢/.test(text)) stageNum = '٢'
  else if (text.includes('سێیەم') || /\b3\b|٣/.test(text)) stageNum = '٣'
  else if (text.includes('چوارەم') || /\b4\b|٤/.test(text)) stageNum = '٤'
  else if (text.includes('پێنجەم') || /\b5\b|٥/.test(text)) stageNum = '٥'

  const raw = `${col.department_label || ''} ${col.stage_title || ''} ${col.class_name || ''}`.toLowerCase()
  let suffix = ''
  if (raw.includes('سایبەر') || raw.includes('سایبه‌ر') || raw.includes('cyber')) {
    suffix = 'سایبەر'
  } else if (raw.includes('ژیری') || raw.includes('زیرەکی') || raw.includes('دەستکرد') || raw.includes('ده‌ستکرد') || /\bai\b/.test(raw)) {
    suffix = 'ژیری'
  } else if (raw.includes('کارگێڕی') || raw.includes('کارگێری') || raw.includes('کارگیری') || raw.includes('ژمێریاری') || raw.includes('accounting') || raw.includes('admin')) {
    suffix = 'کارگێڕی'
  } else if (raw.includes('پڕۆگرام') || raw.includes('پرۆگرام') || raw.includes('بەرنامەسازی') || raw.includes('software') || raw.includes('program')) {
    suffix = 'پڕۆگرام'
  } else if (raw.includes('نێتۆرک') || raw.includes('نێتوۆرک') || raw.includes('نیتۆرک') || raw.includes('نێتۆڕک') || raw.includes('network')) {
    suffix = 'نێتۆرک'
  } else if (raw.includes('وێب') || raw.includes('ویب') || /\bweb\b/.test(raw)) {
    suffix = 'وێب'
  } else if (raw.includes('کۆمپیوتەر') || raw.includes('کۆمپیوته‌ر') || raw.includes('کۆمپیتەر') || raw.includes('computer')) {
    suffix = 'کۆمپیوتەر'
  }

  return stageNum ? (suffix ? `${stageNum} ${suffix}` : stageNum) : (col.stage_title || col.class_name || '—')
}

const getBookletSlotGrades = (slotId) => {
  if (!scheduleData.value?.columns?.length) return []
  const columnsById = new Map(scheduleData.value.columns.map((c) => [Number(c.grade_id), c]))
  const timeGroupsList = scheduleData.value.time_groups || []
  const matchedTg = timeGroupsList.find((tg, idx) => String(tg.id || `slot-${idx}`) === String(slotId))
  const gradeIds = matchedTg?.grade_ids?.length
    ? matchedTg.grade_ids.map(Number)
    : scheduleData.value.columns.map((c) => Number(c.grade_id))

  return gradeIds
    .map((id) => columnsById.get(id))
    .filter(Boolean)
    .map((col) => ({
      grade_id: Number(col.grade_id),
      short_label: formatShortGradeTag(col),
      full_label: col.department_label ? `${col.stage_title} - ${col.department_label}` : (col.stage_title || col.class_name),
    }))
}

const activeSectorGradesTable = computed(() => {
  const tables = proctoringData.value?.tables || []
  if (!tables.length) return null
  return tables.find((t) => String(t.slot_id) === String(activeSectorGradesSlotId.value)) || tables[0]
})

const roomAssignedGradeIdSet = computed(() => {
  return new Set((props.roomSummary?.grades_with_assignments || []).map(Number))
})

const getRoomStudentCountForSectorGrade = (sectorNum, gradeId) => {
  const gId = Number(gradeId)
  if (!roomAssignedGradeIdSet.value.has(gId)) return null
  const secCounts = props.roomSummary?.sector_grade_counts?.[String(sectorNum)]
  if (!secCounts) return null
  return Number(secCounts[String(gId)] ?? 0)
}

const isGradeRoomEmptyInSector = (sectorNum, gradeId) => {
  const cnt = getRoomStudentCountForSectorGrade(sectorNum, gradeId)
  return cnt !== null && cnt === 0
}

const isGradeExcludedFromSector = (slotId, sectorNum, gradeId) => {
  const sKey = String(slotId)
  const secKey = String(sectorNum)
  const gId = Number(gradeId)

  const excludedList = proctoringSectorExcludedGrades.value?.[sKey]?.[secKey]
  if (Array.isArray(excludedList) && excludedList.some((id) => Number(id) === gId)) {
    return true
  }

  const includedList = proctoringSectorIncludedGrades.value?.[sKey]?.[secKey]
  if (Array.isArray(includedList) && includedList.some((id) => Number(id) === gId)) {
    return false
  }

  return isGradeRoomEmptyInSector(sectorNum, gId)
}

const addIdToSectorMap = (mapRef, sKey, secKey, gId) => {
  if (!mapRef.value || Array.isArray(mapRef.value)) {
    mapRef.value = normalizeSectorExcludedGrades(mapRef.value)
  }
  if (!mapRef.value[sKey] || Array.isArray(mapRef.value[sKey])) {
    mapRef.value[sKey] = {}
  }
  if (!Array.isArray(mapRef.value[sKey][secKey])) {
    mapRef.value[sKey][secKey] = []
  }
  if (!mapRef.value[sKey][secKey].some((id) => Number(id) === gId)) {
    mapRef.value[sKey][secKey].push(gId)
  }
}

const removeIdFromSectorMap = (mapRef, sKey, secKey, gId) => {
  const list = mapRef.value?.[sKey]?.[secKey]
  if (!Array.isArray(list)) return
  const idx = list.findIndex((id) => Number(id) === gId)
  if (idx > -1) {
    list.splice(idx, 1)
    if (list.length === 0) {
      delete mapRef.value[sKey][secKey]
    }
    if (Object.keys(mapRef.value[sKey] || {}).length === 0) {
      delete mapRef.value[sKey]
    }
  }
}

const toggleGradeInSector = (slotId, sectorNum, gradeId) => {
  const sKey = String(slotId)
  const secKey = String(sectorNum)
  const gId = Number(gradeId)
  const currentlyExcluded = isGradeExcludedFromSector(slotId, sectorNum, gId)
  const roomEmpty = isGradeRoomEmptyInSector(sectorNum, gId)

  if (currentlyExcluded) {
    // Turn ON
    removeIdFromSectorMap(proctoringSectorExcludedGrades, sKey, secKey, gId)
    if (roomEmpty) {
      addIdToSectorMap(proctoringSectorIncludedGrades, sKey, secKey, gId)
    }
  } else {
    // Turn OFF
    removeIdFromSectorMap(proctoringSectorIncludedGrades, sKey, secKey, gId)
    if (!roomEmpty) {
      addIdToSectorMap(proctoringSectorExcludedGrades, sKey, secKey, gId)
    }
  }
}

const resetSlotSectorGrades = (slotId) => {
  const sKey = String(slotId)
  if (proctoringSectorExcludedGrades.value && !Array.isArray(proctoringSectorExcludedGrades.value)) {
    if (proctoringSectorExcludedGrades.value[sKey]) {
      delete proctoringSectorExcludedGrades.value[sKey]
    }
  }
  if (proctoringSectorIncludedGrades.value && !Array.isArray(proctoringSectorIncludedGrades.value)) {
    if (proctoringSectorIncludedGrades.value[sKey]) {
      delete proctoringSectorIncludedGrades.value[sKey]
    }
  }
  toast.success('کەرتەکانی ئەم کاتە بەپێی هۆڵەکان (Rooms) هاوتاکرانەوە')
}

const totalSectorGradeExclusionsCount = computed(() => {
  let count = 0
  for (const slotMap of Object.values(proctoringSectorExcludedGrades.value || {})) {
    for (const arr of Object.values(slotMap || {})) {
      if (Array.isArray(arr)) count += arr.length
    }
  }
  return count
})

const openBookletLogPrint = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.open(route('exam-schedule.booklet-log.print', params), '_blank')
}

const downloadBookletLogWord = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.location.href = route('exam-schedule.booklet-log.word', params)
}

const openTeacherBookletLogPrint = async () => {
  if (!scheduleData.value?.rows?.length) {
    toast.info('سەرەتا خشتەی تاقیکردنەوەکان دروست بکە')
    return
  }
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  window.open(route('exam-schedule.teacher-booklet-log.print', activeScheduleId.value), '_blank')
}

const downloadTeacherBookletLogWord = async () => {
  if (!scheduleData.value?.rows?.length) {
    toast.info('سەرەتا خشتەی تاقیکردنەوەکان دروست بکە')
    return
  }
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  window.location.href = route('exam-schedule.teacher-booklet-log.word', activeScheduleId.value)
}

const openSectorAbsenceLogPrint = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.open(route('exam-schedule.sector-absence-log.print', params), '_blank')
}

const downloadSectorAbsenceLogWord = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.location.href = route('exam-schedule.sector-absence-log.word', params)
}

const openStudentAbsenceLogPrint = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.open(route('exam-schedule.student-absence-log.print', params), '_blank')
}

const downloadStudentAbsenceLogWord = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.location.href = route('exam-schedule.student-absence-log.word', params)
}

// ==================== PRACTICAL STUDENT ABSENCE LOG (بەپێی کات) ====================
const practicalAbsenceTimeSlots = computed(() => {
  const rows = scheduleData.value?.rows || []
  const order = []
  for (const t of scheduleData.value?.practical_time_slots || []) {
    const clean = String(t || '').trim()
    if (clean && !order.includes(clean)) order.push(clean)
  }
  const daySets = {}
  const sessionCounts = {}
  for (const row of rows) {
    const date = String(row?.date || '')
    for (const cell of Object.values(row?.cells || {})) {
      if (!cell || !cell.subject_name) continue
      const t = String(cell.time || '').trim()
      if (!t) continue
      if (!order.includes(t)) order.push(t)
      if (!daySets[t]) daySets[t] = new Set()
      daySets[t].add(date)
      sessionCounts[t] = (sessionCounts[t] || 0) + 1
    }
  }
  return order
    .filter((t) => daySets[t] && daySets[t].size > 0)
    .map((t) => ({
      time: t,
      time_display: toKurdishDigits(t),
      days_count: daySets[t].size,
      total_pages: daySets[t].size + 1,
      sessions_count: sessionCounts[t] || 0,
    }))
})

const openPracticalAbsenceLogPrint = async (time = null) => {
  if (isPracticalProctoring.value) {
    syncProctoringOverrides()
  }
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = time
    ? { examSchedule: activeScheduleId.value, time }
    : activeScheduleId.value
  window.open(route('exam-schedule.student-absence-log.print', params), '_blank')
}

// ==================== SECTOR COVERS (بەرگی کەرتەکان) ====================
const openSectorCoversPrint = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.open(route('exam-schedule.sector-covers.print', params), '_blank')
}

const downloadSectorCoversWord = async (slotId = null) => {
  if (!proctoringData.value?.tables?.length) {
    toast.info('سەرەتا خشتەی چاودێری دروست بکە')
    return
  }
  syncProctoringOverrides()
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  const params = slotId ? { examSchedule: activeScheduleId.value, slot: slotId } : activeScheduleId.value
  window.location.href = route('exam-schedule.sector-covers.word', params)
}

const openEnvelopeCoversPrint = async () => {
  if (!scheduleData.value?.rows?.length) {
    toast.info('سەرەتا خشتەی تاقیکردنەوەکان دروست بکە')
    return
  }
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  window.open(route('exam-schedule.envelope-covers.print', activeScheduleId.value), '_blank')
}

const downloadEnvelopeCoversWord = async () => {
  if (!scheduleData.value?.rows?.length) {
    toast.info('سەرەتا خشتەی تاقیکردنەوەکان دروست بکە')
    return
  }
  await saveSchedule({ silent: true })
  if (!activeScheduleId.value) return
  window.location.href = route('exam-schedule.envelope-covers.word', activeScheduleId.value)
}
</script>

<template>
  <Layout>
    <div class="exam-schedule-page w-full space-y-5 px-1 py-2 md:px-2" dir="rtl">
      <!-- Page Header -->
      <div
        class="flex flex-col gap-4 rounded-2xl bg-gradient-to-l from-slate-900 via-blue-950 to-indigo-950 p-5 text-white shadow-lg md:flex-row md:items-center md:justify-between"
      >
        <div>
          <div class="flex items-center gap-2.5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-xl">📅</span>
            <div>
              <h1 class="text-xl font-bold md:text-2xl">دروستکردنی خشتەی تاقیکردنەوەکان</h1>
              <p class="mt-0.5 text-sm text-blue-200 md:text-base">
                ڕێکخستنی زیرەکانە بەپێی مامۆستایان، قۆناغەکان، بەشەکان و جووتکردنی وانەکان بەبێ بەریەککەوتن
              </p>
            </div>
          </div>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <button
            type="button"
            @click="showConfigPanel = !showConfigPanel"
            class="rounded-xl border border-white/20 bg-white/10 px-4 py-2 text-sm font-semibold text-white transition hover:bg-white/20"
          >
            {{ showConfigPanel ? 'شاردنەوەی ڕێکخستنەکان' : 'پیشاندانی ڕێکخستنەکان ⚙️' }}
          </button>
          <button
            type="button"
            @click="startNewSchedule"
            class="rounded-xl bg-emerald-500 px-4 py-2 text-sm font-bold text-white shadow transition hover:bg-emerald-600"
          >
            + خشتەی نوێ
          </button>
        </div>
      </div>

      <!-- Exam Type Switcher: Theory vs Practical -->
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <button
          type="button"
          @click="switchExamType('theory')"
          :class="[
            'flex items-center justify-between rounded-2xl border-2 p-4 text-right transition',
            !isPracticalMode
              ? 'border-blue-600 bg-blue-50/90 shadow-md ring-2 ring-blue-200'
              : 'border-slate-200 bg-white hover:border-blue-300 hover:bg-slate-50',
          ]"
        >
          <div class="flex items-center gap-3">
            <span
              :class="[
                'flex h-11 w-11 items-center justify-center rounded-xl text-2xl',
                !isPracticalMode ? 'bg-blue-600 text-white shadow-sm' : 'bg-slate-100',
              ]"
            >
              📝
            </span>
            <div>
              <div class="text-base font-extrabold text-slate-900">خشتەی تاقیکردنەوەی تیۆری</div>
              <div class="text-sm text-slate-500">
                {{ theoryShiftGradesCount }} قۆناغ و بەش
                <span v-if="theorySavedCount > 0"> • {{ theorySavedCount }} خشتەی پاشەکەوتکراو</span>
              </div>
            </div>
          </div>
          <span
            v-if="!isPracticalMode"
            class="rounded-full bg-blue-600 px-3 py-1 text-sm font-bold text-white"
          >
            چالاکە ✓
          </span>
        </button>

        <button
          type="button"
          @click="switchExamType('practical')"
          :class="[
            'flex items-center justify-between rounded-2xl border-2 p-4 text-right transition',
            isPracticalMode
              ? 'border-teal-600 bg-teal-50/90 shadow-md ring-2 ring-teal-200'
              : 'border-slate-200 bg-white hover:border-teal-300 hover:bg-slate-50',
          ]"
        >
          <div class="flex items-center gap-3">
            <span
              :class="[
                'flex h-11 w-11 items-center justify-center rounded-xl text-2xl',
                isPracticalMode ? 'bg-teal-600 text-white shadow-sm' : 'bg-slate-100',
              ]"
            >
              💻
            </span>
            <div>
              <div class="text-base font-extrabold text-slate-900">خشتەی تاقیکردنەوەی پراکتیکی</div>
              <div class="text-sm text-slate-500">
                تەنها وانە پراکتیکییەکان • {{ practicalShiftGradesCount }} قۆناغ ({{ practicalShiftSubjectsCount }} وانە)
                <span v-if="practicalSavedCount > 0"> • {{ practicalSavedCount }} پاشەکەوتکراو</span>
              </div>
            </div>
          </div>
          <span
            v-if="isPracticalMode"
            class="rounded-full bg-teal-600 px-3 py-1 text-sm font-bold text-white"
          >
            چالاکە ✓
          </span>
        </button>
      </div>

      <!-- Shift Switcher: Morning vs Evening -->
      <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <button
          type="button"
          @click="switchShift('evening')"
          :class="[
            'flex items-center justify-between rounded-2xl border-2 p-4 text-right transition',
            activeShift === 'evening'
              ? 'border-indigo-600 bg-indigo-50/90 shadow-md ring-2 ring-indigo-200'
              : 'border-slate-200 bg-white hover:border-indigo-300 hover:bg-slate-50',
          ]"
        >
          <div class="flex items-center gap-3">
            <span
              :class="[
                'flex h-11 w-11 items-center justify-center rounded-xl text-2xl',
                activeShift === 'evening' ? 'bg-indigo-600 text-white shadow-sm' : 'bg-slate-100',
              ]"
            >
              🌙
            </span>
            <div>
              <div class="text-base font-extrabold text-slate-900">دەوامی ئێواران</div>
              <div class="text-sm text-slate-500">
                {{ eveningGradesCount }} قۆناغ و بەش
                <span v-if="eveningSavedCount > 0"> • {{ eveningSavedCount }} خشتەی پاشەکەوتکراو</span>
              </div>
            </div>
          </div>
          <span
            v-if="activeShift === 'evening'"
            class="rounded-full bg-indigo-600 px-3 py-1 text-sm font-bold text-white"
          >
            چالاکە ✓
          </span>
        </button>

        <button
          type="button"
          @click="switchShift('morning')"
          :class="[
            'flex items-center justify-between rounded-2xl border-2 p-4 text-right transition',
            activeShift === 'morning'
              ? 'border-amber-500 bg-amber-50/90 shadow-md ring-2 ring-amber-200'
              : 'border-slate-200 bg-white hover:border-amber-300 hover:bg-slate-50',
          ]"
        >
          <div class="flex items-center gap-3">
            <span
              :class="[
                'flex h-11 w-11 items-center justify-center rounded-xl text-2xl',
                activeShift === 'morning' ? 'bg-amber-500 text-white shadow-sm' : 'bg-slate-100',
              ]"
            >
              ☀️
            </span>
            <div>
              <div class="text-base font-extrabold text-slate-900">دەوامی بەیانیان</div>
              <div class="text-sm text-slate-500">
                {{ morningGradesCount }} قۆناغ و بەش
                <span v-if="morningSavedCount > 0"> • {{ morningSavedCount }} خشتەی پاشەکەوتکراو</span>
              </div>
            </div>
          </div>
          <span
            v-if="activeShift === 'morning'"
            class="rounded-full bg-amber-500 px-3 py-1 text-sm font-bold text-white"
          >
            چالاکە ✓
          </span>
        </button>
      </div>

      <!-- Saved Schedules Strip (filtered by activeShift & examType) -->
      <div v-if="shiftSavedSchedules.length > 0" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <div class="mb-2.5 flex items-center justify-between">
          <h2 class="text-sm font-bold text-slate-700">
            خشتە پاشەکەوتکراوەکانی {{ isPracticalMode ? 'پراکتیکی' : 'تیۆری' }} — {{ activeShift === 'morning' ? 'دەوامی بەیانیان' : 'دەوامی ئێواران' }} ({{ shiftSavedSchedules.length }})
          </h2>
        </div>
        <div class="flex flex-wrap gap-2.5">
          <div
            v-for="sched in shiftSavedSchedules"
            :key="sched.id"
            @click="loadSchedule(sched)"
            :class="[
              'group flex cursor-pointer items-center gap-3 rounded-xl border px-3.5 py-2 transition',
              activeScheduleId === sched.id
                ? 'border-blue-600 bg-blue-50 ring-2 ring-blue-200'
                : 'border-slate-200 bg-slate-50 hover:border-blue-300 hover:bg-white',
            ]"
          >
            <div>
              <div class="text-sm font-bold text-slate-800">{{ sched.title }}</div>
              <div class="text-sm text-slate-500">{{ sched.start_date }} تا {{ sched.end_date }}</div>
            </div>
            <div class="flex items-center gap-1" @click.stop>
              <a
                :href="route('exam-schedule.print', sched.id)"
                target="_blank"
                title="پرێنت"
                class="rounded-lg p-1.5 text-slate-500 hover:bg-blue-100 hover:text-blue-700"
              >
                🖨️
              </a>
              <a
                :href="route('exam-schedule.word', sched.id)"
                title="داگرتن بە وۆرد"
                class="rounded-lg p-1.5 text-slate-500 hover:bg-indigo-100 hover:text-indigo-700"
              >
                📄
              </a>
              <button
                type="button"
                @click="openDeleteModal(sched)"
                title="سڕینەوە"
                class="rounded-lg p-1.5 text-slate-400 hover:bg-red-100 hover:text-red-600"
              >
                🗑️
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- Pre-Generation Configuration Panel -->
      <div v-if="showConfigPanel" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <!-- Step Tabs -->
        <div class="flex flex-wrap border-b border-slate-200 bg-slate-50/80">
          <button
            type="button"
            @click="activeTab = 'dates'"
            :class="[
              'flex items-center gap-2 border-b-2 px-5 py-3.5 text-sm font-bold transition',
              activeTab === 'dates'
                ? 'border-blue-600 bg-white text-blue-700'
                : 'border-transparent text-slate-600 hover:text-slate-900',
            ]"
          >
            <span>١. بەروار و ناونیشان</span>
            <span class="rounded-full bg-blue-100 px-2 py-0.5 text-sm text-blue-700">
              {{ validExamDaysCount }} ڕۆژ
            </span>
          </button>

          <button
            type="button"
            @click="activeTab = 'grades'"
            :class="[
              'flex items-center gap-2 border-b-2 px-5 py-3.5 text-sm font-bold transition',
              activeTab === 'grades'
                ? 'border-blue-600 bg-white text-blue-700'
                : 'border-transparent text-slate-600 hover:text-slate-900',
            ]"
          >
            <span>٢. قۆناغ و بابەتەکان</span>
            <span class="rounded-full bg-slate-200 px-2 py-0.5 text-sm text-slate-700">
              {{ selectedGradeIds.length }} قۆناغ
            </span>
          </button>

          <button
            type="button"
            @click="activeTab = 'pairs'"
            :class="[
              'flex items-center gap-2 border-b-2 px-5 py-3.5 text-sm font-bold transition',
              activeTab === 'pairs'
                ? 'border-blue-600 bg-white text-blue-700'
                : 'border-transparent text-slate-600 hover:text-slate-900',
            ]"
          >
            <span>{{ isPracticalMode ? '٣. گرووپ و پێکەوەبەستن' : '٣. دوو وانە بەیەکەوە' }}</span>
            <span
              :class="[
                'rounded-full px-2 py-0.5 text-sm',
                (isPracticalMode ? practicalSyncGroups.length : pairs.length) > 0
                  ? 'bg-emerald-100 text-emerald-700'
                  : 'bg-slate-200 text-slate-600',
              ]"
            >
              {{ isPracticalMode ? `${practicalSyncGroups.length} پێکەوەبەستن` : `${pairs.length} جووت` }}
            </span>
          </button>

          <button
            type="button"
            @click="activeTab = 'times'"
            :class="[
              'flex items-center gap-2 border-b-2 px-5 py-3.5 text-sm font-bold transition',
              activeTab === 'times'
                ? 'border-blue-600 bg-white text-blue-700'
                : 'border-transparent text-slate-600 hover:text-slate-900',
            ]"
          >
            <span>{{ isPracticalMode ? '٤. کات و تاقیگەکان' : '٤. کات و ڕەنگی قۆناغەکان' }}</span>
            <span class="rounded-full bg-indigo-100 px-2 py-0.5 text-sm text-indigo-700">
              {{ isPracticalMode ? practicalTimeSlots.length : timeGroups.length }} کات
            </span>
          </button>

          <button
            type="button"
            @click="activeTab = 'rules'"
            :class="[
              'flex items-center gap-2 border-b-2 px-5 py-3.5 text-sm font-bold transition',
              activeTab === 'rules'
                ? 'border-blue-600 bg-white text-blue-700'
                : 'border-transparent text-slate-600 hover:text-slate-900',
            ]"
          >
            <span>٥. یاساکان و تێبینییەکان</span>
            <span
              v-if="subjectRules.length > 0"
              class="rounded-full bg-purple-100 px-2 py-0.5 text-sm text-purple-700"
            >
              {{ subjectRules.length }} یاسا
            </span>
          </button>
        </div>

        <!-- TAB 1: Dates & Title -->
        <div v-show="activeTab === 'dates'" class="space-y-5 p-5">
          <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
            <div>
              <label class="mb-1.5 block text-sm font-bold text-slate-700">ناوی پەیمانگە</label>
              <input
                v-model="instituteName"
                type="text"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
              />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-bold text-slate-700">ناونیشانی خشتە</label>
              <input
                v-model="title"
                type="text"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
            <div>
              <label class="mb-1.5 block text-sm font-bold text-slate-700">بەرواری دەستپێک (لە)</label>
              <input
                v-model="startDate"
                type="date"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
              />
            </div>
            <div>
              <label class="mb-1.5 block text-sm font-bold text-slate-700">بەرواری کۆتایی (تاوەکو)</label>
              <input
                v-model="endDate"
                type="date"
                class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-200 focus:outline-none"
              />
            </div>
            <div class="flex items-end">
              <label
                class="flex w-full cursor-pointer items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5"
              >
                <span class="text-sm font-semibold text-slate-700">بەکارهێنانی ژمارەی کوردی (٠١٢٣...)</span>
                <input v-model="useKurdishDigits" type="checkbox" class="h-4 w-4 rounded text-blue-600" />
              </label>
            </div>
          </div>

          <!-- Days Preview (Fridays automatically excluded + click to exclude holidays) -->
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
              <div>
                <h3 class="text-sm font-bold text-slate-800">
                  ڕۆژە گونجاوەکانی تاقیکردنەوە (هەموویان بە شێوەی خۆکار چالاکن ✓ و هەینی لابراوە)
                </h3>
                <p class="text-sm text-slate-500">
                  پێویست ناکات کلیکیان لەسەر بکەیت بۆ هەڵبژاردن! تەنها ئەگەر ڕۆژێک پشووی فەرمییە کلیکی لەسەر بکە بۆ لابردنی.
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <button
                  v-if="excludedDates.length > 0"
                  type="button"
                  @click="restoreAllDates"
                  class="rounded-lg bg-blue-600 px-3 py-1.5 text-sm font-bold text-white transition hover:bg-blue-700"
                >
                  ↺ گەڕاندنەوەی هەموو ڕۆژەکان
                </button>
                <div
                  :class="[
                    'rounded-lg px-3 py-1.5 text-sm font-bold',
                    validExamDaysCount >= maxExamUnitsNeeded
                      ? 'bg-emerald-100 text-emerald-800'
                      : 'bg-amber-100 text-amber-800',
                  ]"
                >
                  بەردەست: {{ validExamDaysCount }} ڕۆژ | پێویست (زۆرترین قۆناغ): {{ maxExamUnitsNeeded }} ڕۆژ
                </div>
              </div>
            </div>

            <div v-if="calendarDaysInRange.length === 0" class="py-4 text-center text-sm text-slate-400">
              بەرواری دەستپێک و کۆتایی هەڵبژێرە بۆ بینینی ڕۆژەکان
            </div>

            <div v-else class="flex flex-wrap gap-2">
              <button
                v-for="day in calendarDaysInRange"
                :key="day.iso"
                type="button"
                @click="toggleExcludedDate(day.iso)"
                :class="[
                  'rounded-xl border px-3 py-2 text-center transition',
                  day.excluded
                    ? 'border-red-300 bg-red-50 text-red-500 line-through'
                    : 'border-emerald-400 bg-emerald-50/80 text-slate-800 shadow-xs hover:border-emerald-600',
                ]"
              >
                <div class="flex items-center justify-center gap-1 text-sm font-bold">
                  <span v-if="!day.excluded" class="text-emerald-600">✓</span>
                  <span v-else class="text-red-500">✕</span>
                  <span>{{ day.dayName }}</span>
                </div>
                <div class="mt-0.5 text-sm text-slate-600">{{ day.formatted }}</div>
              </button>
            </div>
          </div>
        </div>

        <!-- TAB 2: Grades & Subjects -->
        <div v-show="activeTab === 'grades'" class="grid grid-cols-1 gap-5 p-5 lg:grid-cols-12">
          <!-- Grades selector -->
          <div class="space-y-2 lg:col-span-5">
            <h3 class="mb-2 text-sm font-bold text-slate-800">
              قۆناغ و بەشەکانی {{ activeShift === 'morning' ? 'دەوامی بەیانیان' : 'دەوامی ئێواران' }} (ستوونەکانی خشتە)
            </h3>
            <div class="max-h-[420px] space-y-2 overflow-y-auto pl-1">
              <div
                v-for="grade in shiftGrades"
                :key="grade.id"
                @click="activeGradeInspectId = grade.id"
                :class="[
                  'flex cursor-pointer items-center justify-between rounded-xl border p-3 transition',
                  isPracticalMode && getEligibleSubjects(grade).length === 0
                    ? 'border-slate-200 bg-slate-50 opacity-60'
                    : activeGradeInspectId === grade.id
                      ? 'border-blue-500 bg-blue-50/70'
                      : 'border-slate-200 bg-white hover:border-slate-300',
                ]"
              >
                <div class="flex items-center gap-3">
                  <input
                    type="checkbox"
                    :checked="selectedGradeIds.includes(grade.id)"
                    :disabled="isPracticalMode && getEligibleSubjects(grade).length === 0"
                    @click.stop="toggleGradeSelection(grade.id)"
                    class="h-4 w-4 rounded text-blue-600 disabled:cursor-not-allowed disabled:opacity-40"
                  />
                  <div>
                    <div class="text-sm font-bold text-slate-800">{{ formatGradeLabel(grade) }}</div>
                    <div class="text-sm text-slate-500">
                      <template v-if="isPracticalMode">
                        <span v-if="getEligibleSubjects(grade).length > 0" class="font-semibold text-teal-700">
                          {{ getEligibleSubjects(grade).length }} وانەی پراکتیکی
                        </span>
                        <span v-else class="text-slate-400">بێ وانەی پراکتیکی</span>
                        <span class="text-xs text-slate-400"> (لە کۆی {{ grade.subjects.length }})</span>
                      </template>
                      <template v-else>
                        {{ grade.subjects.length }} وانە لە سیستەمدا
                      </template>
                    </div>
                  </div>
                </div>
                <span
                  :class="[
                    'rounded-lg px-2.5 py-1 text-sm font-bold',
                    isPracticalMode && getEligibleSubjects(grade).length === 0
                      ? 'bg-slate-200 text-slate-500'
                      : getGradeExamUnitsCount(grade) <= validExamDaysCount
                        ? 'bg-emerald-100 text-emerald-700'
                        : 'bg-red-100 text-red-700',
                  ]"
                >
                  {{ getGradeExamUnitsCount(grade) }} ڕۆژ
                </span>
              </div>
            </div>
          </div>

          <!-- Subject inspector for selected grade -->
          <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 lg:col-span-7">
            <template v-if="inspectedGrade">
              <div class="mb-3 flex items-center justify-between">
                <div>
                  <h3 class="text-sm font-bold text-slate-800">
                    وانەکانی {{ formatGradeLabel(inspectedGrade) }}
                  </h3>
                  <p class="text-sm text-slate-500">
                    <template v-if="isPracticalMode">
                      تەنها وانە پراکتیکییەکانی ئەم قۆناغە پیشاندەدرێن. هەر وانەیەک نەتەوێت لە خشتەی پراکتیکیدا هەبێت سەحەکەی لابە.
                    </template>
                    <template v-else>
                      هەر وانەیەک نەتەوێت لە خشتەی تیۆریدا هەبێت (بۆ نموونە پڕۆژە) سەحەکەی لابە.
                    </template>
                  </p>
                </div>
                <span class="rounded-lg bg-blue-100 px-2.5 py-1 text-sm font-bold text-blue-700">
                  {{ getGradeExamUnitsCount(inspectedGrade) }} تاقیکردنەوە
                </span>
              </div>

              <div v-if="getEligibleSubjects(inspectedGrade).length === 0" class="py-8 text-center text-sm text-slate-400">
                {{ isPracticalMode ? 'هیچ وانەیەکی پراکتیکی بۆ ئەم قۆناغە تۆمار نەکراوە' : 'هیچ وانەیەک بۆ ئەم قۆناغە تۆمار نەکراوە' }}
              </div>

              <div v-else class="grid max-h-[340px] grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2">
                <label
                  v-for="sub in getEligibleSubjects(inspectedGrade)"
                  :key="sub.id"
                  :class="[
                    'flex cursor-pointer items-center justify-between rounded-xl border p-2.5 transition',
                    excludedSubjectIds.includes(sub.id)
                      ? 'border-slate-200 bg-slate-100 opacity-60'
                      : isPracticalMode
                        ? 'border-teal-200 bg-white hover:border-teal-400'
                        : 'border-slate-200 bg-white hover:border-blue-300',
                  ]"
                >
                  <div class="flex items-center gap-2.5">
                    <input
                      type="checkbox"
                      :checked="!excludedSubjectIds.includes(sub.id)"
                      @change="toggleSubjectExclusion(sub.id)"
                      class="h-4 w-4 rounded text-blue-600"
                    />
                    <div>
                      <div class="flex items-center gap-1.5 text-sm font-bold text-slate-800">
                        <span>{{ sub.name }}</span>
                        <span
                          v-if="sub.practically"
                          class="rounded-md bg-teal-100 px-1.5 py-0.5 text-[11px] font-bold text-teal-800"
                        >
                          پراکتیکی
                        </span>
                      </div>
                      <div class="text-sm text-slate-500">مامۆستا: {{ sub.teacher_name }}</div>
                    </div>
                  </div>
                </label>
              </div>
            </template>
          </div>
        </div>

        <!-- TAB 3: Paired Subjects (Theory) OR Practical Groups & Synced Group Exams (Practical) -->
        <div v-show="activeTab === 'pairs'" class="space-y-5 p-5">
          <!-- PRACTICAL MODE: 1) Configure groups per grade (A, B, C, D...) + 2) Sync groups together for a subject -->
          <template v-if="isPracticalMode">
            <!-- Section A: Per-Grade Practical Groups -->
            <div class="rounded-2xl border border-teal-200 bg-teal-50/50 p-4">
              <div class="mb-3">
                <h3 class="text-sm font-extrabold text-teal-950">
                  ١) دیاریکردنی گرووپەکانی هەر قۆناغێک (A, B, C, D...)
                </h3>
                <p class="mt-0.5 text-xs font-medium text-teal-800">
                  بۆ هەر قۆناغێک دەتوانیت ژمارە و ناوی گرووپەکان بە خواستی خۆت بگۆڕیت (بۆ نموونە قۆناغی یەکەم کۆمپیوتەر بکەیت بە A, B, C, D). هەر گرووپێک ستوونێکی سەربەخۆ لە خشتەکەدا دروست دەکات.
                </p>
              </div>

              <div v-if="selectedGradesList.length === 0" class="rounded-xl border border-dashed border-slate-300 bg-white p-4 text-center text-sm text-slate-500">
                تکایە سەرەتا لە تابی «قۆناغ و بابەتەکان» قۆناغەکان هەڵبژێرە.
              </div>

              <div v-else class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="grade in selectedGradesList"
                  :key="'pgg-' + grade.id"
                  class="rounded-xl border border-slate-200 bg-white p-3.5 shadow-xs"
                >
                  <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <div class="text-sm font-extrabold text-slate-900">
                      {{ grade.stage_title }}
                      <span v-if="grade.department_short || grade.department_kurdish" class="text-teal-700">
                        ({{ grade.department_short || grade.department_kurdish }})
                      </span>
                    </div>
                    <div class="flex flex-wrap gap-1" dir="ltr">
                      <button
                        v-for="preset in PRACTICAL_GROUP_PRESETS"
                        :key="'pr-' + grade.id + '-' + preset.label"
                        type="button"
                        @click="setPracticalGradeGroupPreset(grade.id, preset.groups)"
                        :class="[
                          'rounded-md border px-2 py-0.5 text-[11px] font-bold transition',
                          JSON.stringify(getPracticalGroupsForGrade(grade.id)) === JSON.stringify(preset.groups)
                            ? 'border-teal-600 bg-teal-600 text-white'
                            : 'border-slate-300 bg-slate-50 text-slate-700 hover:bg-teal-50',
                        ]"
                      >
                        {{ preset.label }}
                      </button>
                    </div>
                  </div>

                  <!-- Active group chips -->
                  <div class="mb-2.5 flex flex-wrap gap-1.5" dir="ltr">
                    <span
                      v-for="(grp, gIdx) in getPracticalGroupsForGrade(grade.id)"
                      :key="'gc-' + grade.id + '-' + grp + '-' + gIdx"
                      class="inline-flex items-center gap-1 rounded-lg border border-teal-300 bg-teal-50 px-2.5 py-1 text-xs font-extrabold text-teal-900"
                    >
                      <span>{{ grp }}</span>
                      <button
                        type="button"
                        @click="removePracticalGroupFromGrade(grade.id, gIdx)"
                        class="rounded px-0.5 text-[11px] text-rose-600 hover:bg-rose-100"
                        title="لابردنی گرووپ"
                      >
                        ✕
                      </button>
                    </span>
                  </div>

                  <!-- Add custom group -->
                  <div class="flex gap-1.5">
                    <input
                      v-model="newGroupInputByGrade[String(grade.id)]"
                      type="text"
                      placeholder="گرووپی نوێ (بۆ نموونە G یان سایبەر)"
                      @keyup.enter="addPracticalGroupToGrade(grade.id)"
                      class="flex-1 rounded-lg border border-slate-300 px-2.5 py-1 text-xs font-bold focus:border-teal-500 focus:outline-none"
                    />
                    <button
                      type="button"
                      @click="addPracticalGroupToGrade(grade.id)"
                      class="rounded-lg bg-teal-600 px-3 py-1 text-xs font-bold text-white hover:bg-teal-700"
                    >
                      + زیادکردن
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Section B: Combined / Synced Practical Group Exams (Any Grade/Dept + Any Subject) -->
            <div class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-4">
              <h3 class="text-sm font-extrabold text-indigo-950">
                ٢) پێکەوەبەستنی تاقیکردنەوەی گرووپ و بەشەکان بەیەکەوە (بۆ نموونە یەکەمی کۆمپیوتەر + سایبەر + ژیری)
              </h3>
              <p class="mt-0.5 text-xs font-medium text-indigo-800">
                دەتوانیت هەر تاقیکردنەوەیەکی پراکتیکی لە هەر قۆناغ و بەشێک (تەنانەت ئەگەر ناوی وانەکانیش جیاواز بن، وەک IT لە کۆمپیوتەر لەگەڵ ICT لە سایبەر) لەگەڵ گرووپ و بەشەکانی تر بخەیتە ناو یەک کۆمەڵەوە بۆ ئەوەی بەیەکەوە لە هەمان ڕۆژ و هەمان کاتدا بن.
              </p>

              <div class="mt-4 space-y-4 rounded-xl border border-indigo-200 bg-white p-4">
                <!-- Step 1: Pick Grade/Dept + Practical Subject + Groups -> Add to bundle -->
                <div class="grid grid-cols-1 gap-3 md:grid-cols-12 md:items-end">
                  <div class="md:col-span-4">
                    <label class="mb-1 block text-xs font-bold text-slate-700">١. قۆناغ و بەش</label>
                    <select
                      v-model="syncDraftGradeId"
                      class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-800 focus:border-indigo-500 focus:outline-none"
                    >
                      <option value="">-- قۆناغ و بەش هەڵبژێرە --</option>
                      <option
                        v-for="g in selectedGradesList"
                        :key="'sdg-' + g.id"
                        :value="String(g.id)"
                      >
                        {{ g.stage_title }}{{ g.department_short || g.department_kurdish ? ` (${g.department_short || g.department_kurdish})` : '' }}
                      </option>
                    </select>
                  </div>

                  <div class="md:col-span-5">
                    <label class="mb-1 block text-xs font-bold text-slate-700">٢. وانەی پراکتیکی</label>
                    <select
                      v-model="syncDraftSubjectId"
                      :disabled="!syncDraftGradeObj"
                      class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-800 focus:border-indigo-500 focus:outline-none disabled:bg-slate-100"
                    >
                      <option value="">-- وانەیەک هەڵبژێرە --</option>
                      <option
                        v-for="sub in syncDraftGradeSubjects"
                        :key="'sds-' + sub.id"
                        :value="String(sub.id)"
                      >
                        {{ sub.name }}{{ sub.teacher_name ? ` — ${sub.teacher_name}` : '' }}
                      </option>
                    </select>
                  </div>

                  <div class="md:col-span-3">
                    <button
                      type="button"
                      @click="addItemsToSyncDraftBundle"
                      :disabled="!syncDraftGradeObj || !syncDraftSubjectId || (syncDraftGradeGroups.length > 1 && syncDraftGroups.length === 0)"
                      class="w-full rounded-xl bg-teal-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-teal-700 disabled:cursor-not-allowed disabled:opacity-45"
                    >
                      + خستنە ناو کۆمەڵە
                    </button>
                  </div>
                </div>

                <!-- Group selector chips for chosen grade -->
                <div v-if="syncDraftGradeObj" class="rounded-xl border border-slate-200 bg-slate-50/80 p-3">
                  <div class="mb-2 flex items-center justify-between">
                    <span class="text-xs font-extrabold text-slate-700">
                      ٣. گرووپەکانی «{{ syncDraftGradeObj.stage_title }}{{ syncDraftGradeObj.department_short || syncDraftGradeObj.department_kurdish ? ` (${syncDraftGradeObj.department_short || syncDraftGradeObj.department_kurdish})` : '' }}» هەڵبژێرە:
                    </span>
                    <button
                      v-if="syncDraftGradeGroups.length > 1"
                      type="button"
                      @click="selectAllSyncDraftGroups"
                      class="text-xs font-bold text-teal-700 hover:underline"
                    >
                      هەڵبژاردنی هەموویان
                    </button>
                  </div>
                  <div class="flex flex-wrap gap-2" dir="ltr">
                    <button
                      v-for="grp in syncDraftGradeGroups"
                      :key="'sdgrp-' + grp"
                      type="button"
                      @click="toggleSyncDraftGroup(grp)"
                      :class="[
                        'rounded-lg border px-3 py-1 text-xs font-extrabold transition',
                        syncDraftGroups.includes(grp)
                          ? 'border-teal-600 bg-teal-600 text-white shadow-xs'
                          : 'border-slate-300 bg-white text-slate-800 hover:border-teal-400 hover:bg-teal-50',
                      ]"
                    >
                      {{ grp }}
                    </button>
                  </div>
                </div>

                <!-- Current Draft Bundle Preview + Save Button -->
                <div class="rounded-xl border-2 border-dashed border-indigo-300 bg-indigo-50/40 p-3.5">
                  <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-extrabold text-indigo-950">
                      کۆمەڵەی ئێستا بۆ پێکەوەبەستن ({{ syncDraftBundleItems.length }} گرووپ):
                    </span>
                    <button
                      v-if="syncDraftBundleItems.length > 0"
                      type="button"
                      @click="syncDraftBundleItems = []"
                      class="text-xs font-bold text-rose-600 hover:underline"
                    >
                      بەتاڵکردنەوە
                    </button>
                  </div>

                  <div v-if="syncDraftBundleItems.length === 0" class="py-1 text-xs font-medium text-slate-500">
                    سەرەتا لە سەرەوە قۆناغ و وانە و گرووپەکان هەڵبژێرە و دوگمەی «+ خستنە ناو کۆمەڵە» دابگرە (بۆ نموونە سەرەتا یەکەمی کۆمپیوتەر A و B زیاد بکە، پاشان سایبەر یان ژیری زیاد بکە).
                  </div>

                  <div v-else class="mb-3 flex flex-wrap gap-2">
                    <span
                      v-for="(item, iIdx) in syncDraftBundleItems"
                      :key="'sdbi-' + item.col_key"
                      class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-300 bg-white px-2.5 py-1 text-xs font-bold text-indigo-950 shadow-xs"
                    >
                      <span>{{ getPracticalColLabelByKey(item.col_key) }}:</span>
                      <span class="rounded bg-indigo-100 px-1.5 py-0.5 text-indigo-900">{{ item.subject_name }}</span>
                      <button
                        type="button"
                        @click="removeSyncDraftBundleItem(iIdx)"
                        class="rounded px-1 text-rose-600 hover:bg-rose-100"
                        title="لابردن"
                      >
                        ✕
                      </button>
                    </span>
                  </div>

                  <div class="mt-2 flex flex-wrap items-center justify-between gap-3 border-t border-indigo-200/70 pt-3">
                    <label class="flex cursor-pointer items-center gap-2 text-xs font-bold text-slate-800">
                      <input
                        v-model="syncSameTime"
                        type="checkbox"
                        class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500"
                      />
                      <span>لە هەمان کاتژمێریشدا بێت (هەمان ڕۆژ و هەمان کات)</span>
                    </label>
                    <button
                      type="button"
                      @click="savePracticalSyncBundle"
                      :disabled="syncDraftBundleItems.length < 2"
                      class="rounded-xl bg-indigo-600 px-5 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-45"
                    >
                      ✓ تۆمارکردنی پێکەوەبەستن
                    </button>
                  </div>
                </div>
              </div>

              <!-- Active Synced Rules List -->
              <div class="mt-4">
                <div class="mb-2 text-xs font-extrabold text-slate-700">
                  پێکەوەبەستنە دیاریکراوەکان ({{ practicalSyncGroups.length }})
                </div>
                <div
                  v-if="practicalSyncGroups.length === 0"
                  class="rounded-xl border border-dashed border-slate-300 bg-white/80 p-4 text-center text-xs font-medium text-slate-500"
                >
                  هیچ پێکەوەبەستنێکی تایبەت دیاری نەکراوە — سیستەم خۆکارانە گرووپەکان دابەش دەکات.
                </div>
                <div v-else class="space-y-2">
                  <div
                    v-for="(rule, rIdx) in practicalSyncGroups"
                    :key="rule.id || 'psg-' + rIdx"
                    class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-indigo-200 bg-white px-3.5 py-2.5 shadow-xs"
                  >
                    <div class="flex flex-wrap items-center gap-2">
                      <template v-if="rule.items?.length">
                        <span
                          v-for="it in rule.items"
                          :key="'rit-' + it.col_key"
                          class="inline-flex items-center gap-1 rounded-md border border-teal-300 bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-900"
                        >
                          <span>{{ getPracticalColLabelByKey(it.col_key) }}:</span>
                          <span class="font-extrabold text-indigo-900">{{ it.subject_name }}</span>
                        </span>
                      </template>
                      <template v-else>
                        <span class="rounded-lg bg-indigo-100 px-2.5 py-1 text-xs font-extrabold text-indigo-900">
                          {{ rule.subject_name }}
                        </span>
                        <span class="text-xs font-bold text-slate-500">←</span>
                        <span
                          v-for="ck in rule.col_keys || []"
                          :key="'rck-' + ck"
                          class="rounded-md border border-teal-300 bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-900"
                        >
                          {{ getPracticalColLabelByKey(ck) }}
                        </span>
                      </template>
                      <span class="rounded-md bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                        {{ rule.same_time ? '⏰ هەمان ڕۆژ و هەمان کات' : '📅 هەمان ڕۆژ' }}
                      </span>
                    </div>
                    <button
                      type="button"
                      @click="removePracticalSyncGroup(rIdx)"
                      class="rounded-lg p-1.5 text-red-500 transition hover:bg-red-100"
                      title="لابردن"
                    >
                      ✕
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- THEORY MODE: Existing Paired Subjects (2 Exams on Same Day) -->
          <template v-else>
          <div class="rounded-xl border border-indigo-200 bg-indigo-50/60 p-4">
            <h3 class="text-sm font-bold text-indigo-900">
              دیاریکردنی دوو وانە کە ئاساییە لە هەمان ڕۆژدا بەیەکەوە تاقیکردنەوەیان هەبێت
            </h3>
            <p class="mt-1 text-sm text-indigo-700">
              بۆ نموونە لە قۆناغی یەکەم: (ئایین + دەروونزانی) یان هەر دوو وانەیەکی تری گونجاو. دەتوانیت
              بەیەکجار بۆ هەموو بەشەکانی قۆناغی یەکەم یان بۆ هەر قۆناغێک بە جیا زیادی بکەیت.
            </p>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-4">
              <div>
                <label class="mb-1 block text-sm font-bold text-slate-700">قۆناغ / بەش</label>
                <select
                  v-model="pairTarget"
                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none"
                >
                  <option
                    v-for="st in multiDepartmentStages"
                    :key="'stage-all-' + st.rank"
                    :value="'stage_all_' + st.rank"
                  >
                    ★ هەموو بەشەکانی {{ st.title }} ({{ st.grades.length }} بەش بەیەکجار)
                  </option>
                  <option v-for="g in selectedGradesList" :key="g.id" :value="g.id">
                    {{ formatGradeLabel(g) }}
                  </option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-sm font-bold text-slate-700">وانەی یەکەم</label>
                <select
                  v-model="pairSubjectA"
                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none"
                >
                  <option value="">-- هەڵبژێرە --</option>
                  <option
                    v-for="s in pairAvailableSubjects"
                    :key="'a-' + s.key"
                    :value="s.key"
                    :disabled="isOptionDisabledForA(s)"
                    :class="isOptionDisabledForA(s) ? 'text-slate-400 bg-slate-100' : ''"
                  >
                    {{ formatPairOptionLabel(s, pairSubjectB !== '' && String(pairSubjectB) === String(s.key)) }}
                  </option>
                </select>
              </div>

              <div>
                <label class="mb-1 block text-sm font-bold text-slate-700">وانەی دووەم</label>
                <select
                  v-model="pairSubjectB"
                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-blue-500 focus:outline-none"
                >
                  <option value="">-- هەڵبژێرە --</option>
                  <option
                    v-for="s in pairAvailableSubjects"
                    :key="'b-' + s.key"
                    :value="s.key"
                    :disabled="isOptionDisabledForB(s)"
                    :class="isOptionDisabledForB(s) ? 'text-slate-400 bg-slate-100' : ''"
                  >
                    {{ formatPairOptionLabel(s, pairSubjectA !== '' && String(pairSubjectA) === String(s.key)) }}
                  </option>
                </select>
              </div>

              <div class="flex items-end">
                <button
                  type="button"
                  :disabled="!pairSubjectA || !pairSubjectB || pairSubjectA === pairSubjectB"
                  @click="addPair"
                  class="w-full rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  + زیادکردنی جووت
                </button>
              </div>
            </div>

            <!-- Auto-Apply to Other Departments in the Same Stage -->
            <div
              v-if="siblingGradesInSameStage.length > 0"
              class="mt-4 rounded-xl border border-indigo-200 bg-white/90 p-3.5"
            >
              <label class="flex cursor-pointer items-center gap-2.5">
                <input
                  v-model="applyPairToSiblings"
                  type="checkbox"
                  class="h-4 w-4 rounded text-indigo-600"
                />
                <span class="text-sm font-extrabold text-indigo-950">
                  جێبەجێکردنی ڕێک هەمان جووت بۆ بەشەکانی تری {{ selectedPairGrade?.stage_title }} بە ئۆتۆماتیکی
                </span>
              </label>

              <div v-if="applyPairToSiblings" class="mt-2.5 flex flex-wrap gap-2 pr-6">
                <button
                  v-for="sib in siblingGradesInSameStage"
                  :key="'sib-' + sib.id"
                  type="button"
                  @click="toggleSiblingSelection(sib.id)"
                  :class="[
                    'flex items-center gap-1.5 rounded-lg border px-2.5 py-1.5 text-sm font-bold transition',
                    selectedSiblingIds.includes(sib.id)
                      ? 'border-indigo-500 bg-indigo-50 text-indigo-900'
                      : 'border-slate-200 bg-slate-50 text-slate-400 line-through',
                  ]"
                >
                  <span>{{ selectedSiblingIds.includes(sib.id) ? '✓' : '✕' }}</span>
                  <span>{{ sib.department_short || sib.department_kurdish || sib.class_name }}</span>
                  <span
                    v-if="siblingMatchStatus(sib).ready"
                    :class="[
                      'rounded px-1.5 py-0.5 text-xs',
                      siblingMatchStatus(sib).matched
                        ? 'bg-emerald-100 text-emerald-700'
                        : 'bg-slate-200 text-slate-500',
                    ]"
                  >
                    {{ siblingMatchStatus(sib).reason }}
                  </span>
                </button>
              </div>
            </div>
          </div>

          <!-- Active Pairs List -->
          <div>
            <h4 class="mb-2.5 text-sm font-bold text-slate-700">جووتە دیاریکراوەکان ({{ pairs.length }})</h4>
            <div v-if="pairs.length === 0" class="rounded-xl border border-dashed border-slate-300 p-6 text-center text-sm text-slate-400">
              هیچ جووتێک دیاری نەکراوە — هەموو وانەکان لە ڕۆژی جیاوازدا دادەنرێن
            </div>
            <div v-else class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-3">
              <div
                v-for="(pair, idx) in pairs"
                :key="idx"
                class="flex items-center justify-between rounded-xl border border-emerald-200 bg-emerald-50/70 px-3.5 py-2.5"
              >
                <div>
                  <div class="text-sm font-semibold text-emerald-700">{{ describePair(pair).gradeLabel }}</div>
                  <div class="mt-0.5 text-sm font-bold text-slate-800">
                    {{ describePair(pair).aName }}
                    <span class="mx-1 text-emerald-600">+</span>
                    {{ describePair(pair).bName }}
                  </div>
                </div>
                <div class="flex items-center gap-1">
                  <button
                    v-if="getCopyableSiblingsForPair(pair).length > 0"
                    type="button"
                    @click="copyPairToSameStageSiblings(pair)"
                    class="rounded-lg bg-indigo-100 px-2 py-1 text-sm font-bold text-indigo-700 transition hover:bg-indigo-200"
                    title="جێبەجێکردنی هەمان جووت بۆ بەشەکانی تری هەمان قۆناغ"
                  >
                    + بۆ {{ getCopyableSiblingsForPair(pair).length }} بەشی تر
                  </button>
                  <button
                    type="button"
                    @click="removePair(idx)"
                    class="rounded-lg p-1.5 text-red-500 transition hover:bg-red-100"
                    title="لابردن"
                  >
                    ✕
                  </button>
                </div>
              </div>
            </div>
          </div>
          </template>
        </div>

        <!-- TAB 4: Exam Time Groups & Background Colors -->
        <div v-show="activeTab === 'times'" class="space-y-4 p-5">
          <!-- Practical Mode: Time Slots + Labs + Max Groups per Teacher Slot -->
          <div v-if="isPracticalMode" class="space-y-5">
            <div class="rounded-xl border border-teal-200 bg-teal-50/70 p-4">
              <h3 class="text-sm font-bold text-teal-950">
                🧪 ڕێکخستنی کاتەکان و تاقیگەکان بۆ خشتەی پراکتیکی (عەمەلی)
              </h3>
              <p class="mt-1 text-sm text-teal-800">
                بۆ هەر ڕۆژێکی تاقیکردنەوە سیستەم بە شێوەی خۆکار کات (بۆ نموونە 3:00، 4:30) و تاقیگە (Lab 1..Lab 6) دەداتە هەر گرووپێک بەبێ تێکهەڵچوونی تاقیگە یان مامۆستا.
              </p>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
              <!-- Practical Time Slots -->
              <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <h4 class="mb-2 text-sm font-extrabold text-slate-800">⏰ کاتەکانی تاقیکردنەوە (Time Slots)</h4>
                <div class="mb-3 flex flex-wrap gap-2">
                  <span
                    v-for="(slot, sIdx) in practicalTimeSlots"
                    :key="'pts-' + sIdx"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-teal-300 bg-teal-50 px-3 py-1.5 text-sm font-bold text-teal-900"
                    dir="ltr"
                  >
                    <span>{{ slot }}</span>
                    <button
                      type="button"
                      @click="removePracticalTimeSlot(sIdx)"
                      class="rounded px-1 text-xs text-rose-600 hover:bg-rose-100"
                      title="لابردن"
                    >
                      ✕
                    </button>
                  </span>
                </div>
                <div class="flex gap-2">
                  <input
                    v-model="newPracticalTimeSlot"
                    type="text"
                    dir="ltr"
                    placeholder="بۆ نموونە: 6:30"
                    @keyup.enter="addPracticalTimeSlot"
                    class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-bold focus:border-teal-500 focus:outline-none"
                  />
                  <button
                    type="button"
                    @click="addPracticalTimeSlot"
                    class="rounded-lg bg-teal-600 px-4 py-1.5 text-sm font-bold text-white hover:bg-teal-700"
                  >
                    + زیادکردن
                  </button>
                </div>
              </div>

              <!-- Practical Labs / Halls -->
              <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
                <h4 class="mb-2 text-sm font-extrabold text-slate-800">🖥️ تاقیگەکان و هۆڵەکان (LAB تاقیگە)</h4>
                <div class="mb-3 flex flex-wrap gap-2">
                  <span
                    v-for="(lab, lIdx) in practicalLabs"
                    :key="'plab-' + lIdx"
                    class="inline-flex items-center gap-1.5 rounded-lg border border-indigo-300 bg-indigo-50 px-3 py-1.5 text-sm font-bold text-indigo-900"
                    dir="ltr"
                  >
                    <span>{{ lab }}</span>
                    <button
                      type="button"
                      @click="removePracticalLab(lIdx)"
                      class="rounded px-1 text-xs text-rose-600 hover:bg-rose-100"
                      title="لابردن"
                    >
                      ✕
                    </button>
                  </span>
                </div>
                <div class="flex gap-2">
                  <input
                    v-model="newPracticalLab"
                    type="text"
                    dir="ltr"
                    placeholder="بۆ نموونە: Lab 7 یان Hall 1"
                    @keyup.enter="addPracticalLab"
                    class="flex-1 rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-bold focus:border-indigo-500 focus:outline-none"
                  />
                  <button
                    type="button"
                    @click="addPracticalLab"
                    class="rounded-lg bg-indigo-600 px-4 py-1.5 text-sm font-bold text-white hover:bg-indigo-700"
                  >
                    + زیادکردن
                  </button>
                </div>
              </div>
            </div>

            <!-- Subject <-> Lab Rules (Dedicated/Exclusive Labs & Required Labs for Subjects) -->
            <div class="rounded-2xl border border-indigo-200 bg-indigo-50/50 p-4 shadow-xs">
              <div class="mb-3">
                <h4 class="text-sm font-extrabold text-indigo-950">
                  🎯 تەرخانکردنی تاقیگە / هۆڵ بۆ وانەکان (تاقیگەی تایبەت و مەرجی تاقیگە)
                </h4>
                <p class="mt-0.5 text-xs text-indigo-800">
                  دەتوانیت تاقیگە یان هۆڵێک تایبەت بکەیت تەنها بۆ وانەیەک (هیچ وانەیەکی تر تێیدا دانەنرێت)، یان مەرج دابنێیت کە هەتا ئەو تاقیگەیە بەردەست بێت هیچ تاقیگەیەکی تر نەدرێت بەو وانەیە.
                </p>
              </div>

              <div class="grid grid-cols-1 gap-3 md:grid-cols-12">
                <div class="md:col-span-4">
                  <label class="mb-1 block text-xs font-bold text-slate-700">بۆ کام قۆناغ؟</label>
                  <select
                    v-model="labRuleScope"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                  >
                    <option value="all">★ هەموو قۆناغ و بەشەکان</option>
                    <option v-for="g in selectedGradesList" :key="'lrs-' + g.id" :value="g.id">
                      {{ formatGradeLabel(g) }}
                    </option>
                  </select>
                </div>

                <div class="md:col-span-5">
                  <label class="mb-1 block text-xs font-bold text-slate-700">وانەی پراکتیکی</label>
                  <select
                    v-model="labRuleSubjectKey"
                    class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-indigo-500 focus:outline-none"
                  >
                    <option value="">-- وانەکە هەڵبژێرە --</option>
                    <option
                      v-for="s in labRuleAvailableSubjects"
                      :key="'lrsub-' + s.key"
                      :value="s.key"
                    >
                      {{ s.name }}
                    </option>
                  </select>
                </div>

                <div class="flex items-end md:col-span-3">
                  <button
                    type="button"
                    :disabled="!labRuleSubjectKey || labRuleSelectedLabs.length === 0 || (!labRuleExclusive && !labRulePreferAssigned)"
                    @click="addPracticalLabRule"
                    class="w-full rounded-xl bg-indigo-600 px-3 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-indigo-700 disabled:cursor-not-allowed disabled:opacity-50"
                  >
                    + زیادکردنی یاسای تاقیگە
                  </button>
                </div>
              </div>

              <!-- Select labs/halls chips -->
              <div class="mt-3">
                <div class="mb-1.5 text-xs font-bold text-slate-700">تاقیگە یان هۆڵەکان هەڵبژێرە (دەتوانیت یەک یان زیاتر هەڵبژێریت):</div>
                <div class="flex flex-wrap gap-2">
                  <button
                    v-for="lab in practicalLabs"
                    :key="'lrc-' + lab"
                    type="button"
                    dir="ltr"
                    @click="toggleLabRuleDraftLab(lab)"
                    :class="[
                      'rounded-lg border px-3 py-1.5 text-xs font-extrabold transition',
                      labRuleSelectedLabs.includes(lab)
                        ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs'
                        : 'border-slate-300 bg-white text-slate-700 hover:border-indigo-400',
                    ]"
                  >
                    <span v-if="labRuleSelectedLabs.includes(lab)" class="mr-1">✓</span>
                    {{ lab }}
                  </button>
                </div>
              </div>

              <!-- Two rule mode toggles -->
              <div class="mt-3 grid grid-cols-1 gap-2.5 md:grid-cols-2">
                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-teal-200 bg-white p-2.5">
                  <input
                    v-model="labRulePreferAssigned"
                    type="checkbox"
                    class="mt-0.5 h-4 w-4 rounded text-teal-600"
                  />
                  <div>
                    <div class="text-xs font-extrabold text-teal-950">
                      🎯 مەرجی تاقیگە بۆ وانەکە
                    </div>
                    <div class="text-xs text-slate-600">
                      هەتا ئەم تاقیگە/هۆڵە بەردەست بێت، هیچ تاقیگەیەکی تر نەدرێت بەم وانەیە.
                    </div>
                  </div>
                </label>

                <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-amber-200 bg-white p-2.5">
                  <input
                    v-model="labRuleExclusive"
                    type="checkbox"
                    class="mt-0.5 h-4 w-4 rounded text-amber-600"
                  />
                  <div>
                    <div class="text-xs font-extrabold text-amber-950">
                      🔒 تاقیگەی تایبەت (تەنها بۆ ئەم وانەیە)
                    </div>
                    <div class="text-xs text-slate-600">
                      ئەم تاقیگە/هۆڵە تەنها بۆ ئەم وانەیە بێت و هیچ وانەیەکی تر تێیدا دانەنرێت.
                    </div>
                  </div>
                </label>
              </div>

              <!-- Active Lab Rules List -->
              <div v-if="practicalLabRules.length > 0" class="mt-3 space-y-2">
                <div class="text-xs font-bold text-slate-700">
                  یاسا چالاکەکانی تاقیگە ({{ practicalLabRules.length }}):
                </div>
                <div class="grid grid-cols-1 gap-2 md:grid-cols-2">
                  <div
                    v-for="(rule, rIdx) in practicalLabRules"
                    :key="rule.id || ('plr-' + rIdx)"
                    class="flex items-center justify-between gap-2 rounded-xl border border-indigo-200 bg-white px-3 py-2 shadow-2xs"
                  >
                    <div class="space-y-1">
                      <div class="text-xs font-semibold text-slate-500">{{ describeLabRuleScope(rule) }}</div>
                      <div class="flex flex-wrap items-center gap-1.5">
                        <span class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-extrabold text-indigo-950">
                          {{ rule.subject_name }}
                        </span>
                        <span class="text-xs font-bold text-slate-400">←</span>
                        <span
                          v-for="ln in rule.labs"
                          :key="'rln-' + ln"
                          dir="ltr"
                          class="rounded-md border border-slate-300 bg-slate-100 px-2 py-0.5 text-xs font-bold text-slate-800"
                        >
                          {{ ln }}
                        </span>
                      </div>
                      <div class="flex flex-wrap gap-1.5">
                        <span
                          v-if="rule.prefer_assigned_labs"
                          class="rounded-md bg-teal-50 px-2 py-0.5 text-[11px] font-bold text-teal-800 border border-teal-200"
                        >
                          🎯 مەرجی تاقیگە (هەتا بەردەست بێت)
                        </span>
                        <span
                          v-if="rule.exclusive_lab"
                          class="rounded-md bg-amber-50 px-2 py-0.5 text-[11px] font-bold text-amber-900 border border-amber-200"
                        >
                          🔒 تایبەت تەنها بۆ ئەم وانەیە
                        </span>
                      </div>
                    </div>
                    <button
                      type="button"
                      @click="removePracticalLabRule(rIdx)"
                      class="rounded-lg p-1.5 text-red-500 transition hover:bg-red-100"
                      title="لابردن"
                    >
                      ✕
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Max groups per teacher per slot -->
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-slate-200 bg-slate-50 p-4">
              <div>
                <div class="text-sm font-bold text-slate-800">
                  زۆرترین ژمارەی گرووپ بۆ هەر مامۆستایەک لە یەک کاتدا (هەمان وانە)
                </div>
                <div class="mt-0.5 text-xs text-slate-600">
                  بۆ نموونە (٢) واتا مامۆستایەک دەتوانێت لە کاتژمێر 3:00 سەرپەرشتی دوو گرووپی هەمان وانە بکات (وەک A و B لە Lab 1 و Lab 2) و گرووپەکانی تر بچنە کاتژمێری دواتر.
                </div>
              </div>
              <input
                v-model.number="maxGroupsPerTeacherSlot"
                type="number"
                min="1"
                max="6"
                class="w-24 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-center text-sm font-extrabold text-slate-900 focus:border-teal-500 focus:outline-none"
              />
            </div>
          </div>

          <!-- Theory Mode: Existing Time Groups & Background Colors -->
          <template v-else>
          <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-blue-200 bg-blue-50/70 p-4">
            <div>
              <h3 class="text-sm font-bold text-blue-950">
                دیاریکردنی کاتی تاقیکردنەوە و ڕەنگی باگراوند بۆ قۆناغەکان
              </h3>
              <p class="mt-0.5 text-sm text-blue-800">
                ئەو قۆناغانەی لە هەمان کاتدا تاقیکردنەوەیان هەیە بخەرە ناو یەک گرووپەوە؛ هەموویان هەمان ڕەنگی باگراوندیان پێ دەدرێت لە خشتەکەدا و لە پرێنت و وۆردیشدا، و تێبینی کاتەکەیان خۆکارانە لە خوارەوەی خشتەکە دەنووسرێت.
              </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
              <button
                v-if="hasRoomTimeSlotsForActiveShift"
                type="button"
                @click="syncTimeGroupsFromRooms"
                class="rounded-xl border border-emerald-300 bg-emerald-50 px-3.5 py-2 text-sm font-bold text-emerald-800 shadow-xs transition hover:bg-emerald-100"
              >
                🔄 هاوتاکردن لە هۆڵەکانەوە (Rooms)
              </button>
              <button
                type="button"
                @click="addTimeGroup"
                class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700"
              >
                + زیادکردنی گرووپی کات
              </button>
            </div>
          </div>

          <div class="space-y-4">
            <div
              v-for="(group, gIdx) in timeGroups"
              :key="group.id"
              class="rounded-2xl border-2 p-4 transition"
              :style="{
                backgroundColor: group.bg_color ? group.bg_color + '55' : '#f8fafc',
                borderColor: group.header_bg || '#cbd5e1',
              }"
            >
              <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 pb-3">
                <div class="flex flex-wrap items-center gap-3">
                  <span
                    class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-400 text-sm font-extrabold shadow-xs"
                    :style="{
                      backgroundColor: group.bg_color || '#ffffff',
                      color: group.header_text || '#1e293b',
                    }"
                  >
                    {{ toKurdishDigits(gIdx + 1) }}
                  </span>

                  <div class="flex items-center gap-2">
                    <label class="text-sm font-bold text-slate-700">کاتژمێری دەستپێک:</label>
                    <input
                      v-model="group.time"
                      type="text"
                      placeholder="بۆ نموونە: ٣:٠٠"
                      class="w-28 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-center text-sm font-bold text-slate-800 focus:border-blue-500 focus:outline-none"
                    />
                  </div>

                  <!-- Color Presets -->
                  <div class="flex items-center gap-1.5">
                    <span class="text-sm font-bold text-slate-700">ڕەنگ:</span>
                    <button
                      v-for="preset in TIME_COLOR_PRESETS"
                      :key="preset.name"
                      type="button"
                      :title="preset.name"
                      @click="setTimeGroupColor(group, preset)"
                      :class="[
                        'h-6 w-6 rounded-full border-2 transition',
                        group.bg_color === preset.bg_color
                          ? 'scale-110 border-slate-900 ring-2 ring-slate-400'
                          : 'border-slate-300 hover:scale-105',
                      ]"
                      :style="{ backgroundColor: preset.bg_color || '#ffffff' }"
                    ></button>
                  </div>
                </div>

                <button
                  v-if="timeGroups.length > 1"
                  type="button"
                  @click="removeTimeGroup(gIdx)"
                  class="rounded-lg bg-red-50 px-2.5 py-1 text-sm font-bold text-red-600 transition hover:bg-red-100"
                >
                  سڕینەوە ✕
                </button>
              </div>

              <!-- Stage / Grade Chips -->
              <div class="mt-3">
                <div class="mb-2 text-sm font-bold text-slate-700">قۆناغەکانی ئەم کاتە هەڵبژێرە:</div>
                <div class="flex flex-wrap gap-2">
                  <!-- Quick toggle for all Stage 1 departments -->
                  <button
                    v-if="stageOneGrades.length > 1"
                    type="button"
                    @click="toggleAllStageOneInTimeGroup(group)"
                    :class="[
                      'rounded-xl border px-3 py-1.5 text-sm font-extrabold transition',
                      areAllStageOneInGroup(group)
                        ? 'border-slate-800 bg-slate-800 text-white shadow-xs'
                        : 'border-dashed border-slate-400 bg-white text-slate-700 hover:border-slate-700',
                    ]"
                  >
                    ★ هەموو قۆناغی یەکەم ({{ stageOneGrades.length }} بەش)
                  </button>

                  <button
                    v-for="g in selectedGradesList"
                    :key="group.id + '-g-' + g.id"
                    type="button"
                    @click="toggleGradeInTimeGroup(group, g.id)"
                    :class="[
                      'rounded-xl border px-3 py-1.5 text-sm font-bold transition',
                      group.grade_ids.includes(g.id)
                        ? 'border-slate-800 shadow-xs ring-1 ring-slate-700'
                        : 'border-slate-300 bg-white/90 text-slate-600 hover:border-slate-500',
                    ]"
                    :style="
                      group.grade_ids.includes(g.id)
                        ? {
                            backgroundColor: group.header_bg || '#1e293b',
                            color: group.header_text || '#ffffff',
                          }
                        : {}
                    "
                  >
                    <span v-if="group.grade_ids.includes(g.id)" class="ml-1">✓</span>
                    {{ formatGradeLabel(g) }}
                  </button>
                </div>
              </div>

              <!-- Live Auto-Generated Sentence Preview -->
              <div
                v-if="formatTimeGroupLabel(group)"
                class="mt-3 flex items-center gap-2 rounded-xl border border-slate-200 bg-white/90 px-3 py-2 text-sm font-bold text-slate-800"
              >
                <span
                  class="inline-block h-4 w-4 shrink-0 rounded border border-slate-500"
                  :style="{ backgroundColor: group.bg_color || '#ffffff' }"
                ></span>
                <span>{{ formatTimeGroupLabel(group) }}</span>
              </div>
            </div>
          </div>
          </template>
        </div>

        <!-- TAB 5: Subject Placement Rules, Teacher Sync Rules & Notes -->
        <div v-show="activeTab === 'rules'" class="space-y-6 p-5">
          <!-- Subject Day Placement Rules -->
          <div class="rounded-2xl border border-purple-200 bg-purple-50/50 p-4">
            <h3 class="text-sm font-bold text-purple-950">
              یاسای ڕۆژی وانەکان (سەرەتا / کۆتایی خشتە)
            </h3>
            <p class="mt-1 text-sm text-purple-800">
              دەتوانیت بۆ هەر وانەیەک دیاری بکەیت لە چەند ڕۆژی سەرەتادا نەبێت، یان لە سەرەتادا بێت، یان بکەوێتە کۆتایی خشتەکە (بۆ هەموو قۆناغەکان بەیەکجار یان قۆناغێکی دیاریکراو).
            </p>

            <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-12">
              <div class="md:col-span-3">
                <label class="mb-1 block text-sm font-bold text-slate-700">بۆ کام قۆناغ؟</label>
                <select
                  v-model="ruleScope"
                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                >
                  <option value="all">★ هەموو قۆناغ و بەشەکان</option>
                  <option v-for="g in selectedGradesList" :key="'rs-' + g.id" :value="g.id">
                    {{ formatGradeLabel(g) }}
                  </option>
                </select>
              </div>

              <div class="md:col-span-3">
                <label class="mb-1 block text-sm font-bold text-slate-700">وانەکە</label>
                <select
                  v-model="ruleSubjectKey"
                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                >
                  <option value="">-- هەڵبژێرە --</option>
                  <option
                    v-for="s in ruleAvailableSubjects"
                    :key="'rsub-' + s.key"
                    :value="s.key"
                    :disabled="s.hasRule"
                    :class="s.hasRule ? 'bg-slate-100 text-slate-400' : ''"
                  >
                    {{ formatRuleOptionLabel(s) }}
                  </option>
                </select>
              </div>

              <div class="md:col-span-3">
                <label class="mb-1 block text-sm font-bold text-slate-700">جۆری یاسا</label>
                <select
                  v-model="ruleType"
                  class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-purple-500 focus:outline-none"
                >
                  <option value="avoid_start">🔴 لە سەرەتادا نەبێت</option>
                  <option value="prefer_start">🟢 لە سەرەتادا بێت</option>
                  <option value="prefer_end">🟣 لە کۆتاییدا بێت</option>
                </select>
              </div>

              <div class="md:col-span-1">
                <label class="mb-1 block text-sm font-bold text-slate-700">چەند ڕۆژ؟</label>
                <input
                  v-model.number="ruleDaysCount"
                  type="number"
                  min="1"
                  max="15"
                  class="w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2.5 text-center text-sm font-bold focus:border-purple-500 focus:outline-none"
                />
              </div>

              <div class="flex items-end md:col-span-2">
                <button
                  type="button"
                  :disabled="!ruleSubjectKey"
                  @click="addSubjectRule"
                  class="w-full rounded-xl bg-purple-600 px-3 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-purple-700 disabled:cursor-not-allowed disabled:opacity-50"
                >
                  + زیادکردن
                </button>
              </div>
            </div>

            <!-- Active Subject Rules List -->
            <div v-if="subjectRules.length > 0" class="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
              <div
                v-for="(rule, idx) in subjectRules"
                :key="rule.id"
                :class="['flex items-center justify-between rounded-xl border px-3 py-2', describeSubjectRule(rule).cardClass]"
              >
                <div>
                  <div class="text-sm font-semibold text-slate-600">{{ describeSubjectRule(rule).scopeLabel }}</div>
                  <div class="mt-0.5 flex flex-wrap items-center gap-1.5">
                    <span class="text-sm font-bold text-slate-900">{{ rule.subject_name }}</span>
                    <span :class="['rounded-md border px-2 py-0.5 text-sm font-bold', describeSubjectRule(rule).badgeClass]">
                      {{ describeSubjectRule(rule).badge }}
                    </span>
                  </div>
                </div>
                <button
                  type="button"
                  @click="removeSubjectRule(idx)"
                  class="rounded-lg p-1.5 text-red-500 transition hover:bg-red-100"
                  title="لابردن"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>

          <div class="space-y-3">
            <h3 class="text-sm font-bold text-slate-800">یاساکانی هاوڕۆژکردنی مامۆستایان و قۆناغەکان</h3>

            <label
              :class="[
                'flex cursor-pointer items-start gap-3 rounded-xl p-3.5',
                isPracticalMode
                  ? 'border-2 border-teal-400 bg-teal-50/80'
                  : 'border border-slate-200 bg-slate-50',
              ]"
            >
              <input v-model="avoidTeacherSameSlot" type="checkbox" class="mt-1 h-4 w-4 rounded text-teal-600" />
              <div>
                <div :class="['text-sm font-bold', isPracticalMode ? 'text-teal-950' : 'text-slate-800']">
                  ڕێگریکردن لە بەریەککەوتنی هەمان مامۆستا لە هەمان کاتدا (تاقیگە){{ isPracticalMode ? ' (پێشنیارکراو ★)' : '' }}
                </div>
                <div :class="['text-sm', isPracticalMode ? 'text-teal-800' : 'text-slate-500']">
                  لە تاقیکردنەوەی پراکتیکیدا هەمان مامۆستا ناتوانێت لە هەمان کاتژمێردا لە دوو تاقیگە یان دوو قۆناغی جیاوازدا تاقیکردنەوە ئەنجام بدات.
                </div>
              </div>
            </label>

            <div
              v-if="isPracticalMode"
              class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-teal-200 bg-teal-50/50 p-3.5"
            >
              <div>
                <div class="text-sm font-bold text-teal-950">
                  سنووری ژمارەی تاقیگە بەردەستەکان لە هەر کاتێکدا (ئارەزوومەندانە)
                </div>
                <div class="text-sm text-teal-800">
                  ئەگەر ژمارەی تاقیگەکانی پەیمانگە سنووردارە (بۆ نموونە ٣ یان ٤ تاقیگە)، لێرە بینووسە تاوەکو لە یەک کاتدا زیاتر لەو ژمارەیە تاقیکردنەوەی پراکتیکی دانەنرێت (٠ = بێ سنوور).
                </div>
              </div>
              <div class="flex items-center gap-2">
                <input
                  v-model.number="maxLabsPerSlot"
                  type="number"
                  min="0"
                  max="50"
                  class="w-24 rounded-xl border border-teal-300 bg-white px-3 py-2 text-center text-sm font-bold text-slate-900 focus:border-teal-500 focus:outline-none"
                />
                <span class="text-sm font-bold text-teal-900">تاقیگە</span>
              </div>
            </div>

            <label
              v-if="!isPracticalMode"
              class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
            >
              <input v-model="syncSameTeacherSameSubject" type="checkbox" class="mt-1 h-4 w-4 rounded text-blue-600" />
              <div>
                <div class="text-sm font-bold text-slate-800">
                  هاوڕۆژکردنی وانەی هەمان مامۆستا لە نێوان قۆناغ و بەشەکاندا{{ !isPracticalMode ? ' (پێشنیارکراو)' : '' }}
                </div>
                <div class="text-sm text-slate-500">
                  ئەگەر مامۆستایەک هەمان وانەی هەبێت بۆ چەند قۆناغ یان بەشێک، ئەلگۆریتمەکە بە ئۆتۆماتیکی دەیانخاتە هەمان ڕۆژ.
                </div>
              </div>
            </label>

            <label class="flex cursor-pointer items-start gap-3 rounded-xl border-2 border-emerald-300 bg-emerald-50/70 p-3.5">
              <input v-model="avoidTeacherOtherTimeSlot" type="checkbox" class="mt-1 h-4 w-4 rounded text-emerald-600" />
              <div>
                <div class="text-sm font-bold text-emerald-950">
                  عەدالەتی مامۆستایان: ڕێگریکردن لە هەبوونی تاقیکردنەوەی هەمان مامۆستا لە دوو کاتی جیاوازی هەمان ڕۆژدا (پێشنیارکراو ★)
                </div>
                <div class="text-sm text-emerald-800">
                  <template v-if="isPracticalMode">
                    ئەگەر مامۆستایەک لە کاتژمێری یەکەمدا تاقیکردنەوەی هەبێت (بۆ نموونە 3:00)، ئەلگۆریتمەکە تا دەکرێت لە هەمان ڕۆژدا لە کاتژمێری دووەمدا (بۆ نموونە 4:30) تاقیکردنەوەی بۆ دانانێت تا کاتی تەواوی هەبێت بۆ سەحکردنی کۆمپیوتەرەکان (تەنها ئەگەر ناچاری بێت ڕێگەی پێدەدات).
                  </template>
                  <template v-else>
                    ئەگەر مامۆستایەک لە کاتێکدا تاقیکردنەوەی هەبێت (بۆ نموونە کاتژمێر ٣:٠٠)، ئەلگۆریتمەکە هەوڵدەدات لە هەمان ڕۆژدا لە کاتەکەی تردا (بۆ نموونە ٤:١٥) تاقیکردنەوەی بۆ دانەنێت و بە عەدالەت وانەکان دابەش بکات.
                  </template>
                </div>
              </div>
            </label>

            <label
              v-if="!isPracticalMode"
              class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
            >
              <input v-model="syncStageOneCommon" type="checkbox" class="mt-1 h-4 w-4 rounded text-blue-600" />
              <div>
                <div class="text-sm font-bold text-slate-800">
                  هاوڕۆژکردنی وانە هاوبەشەکانی قۆناغی یەکەم (لە نێوان هەموو بەشەکاندا)
                </div>
                <div class="text-sm text-slate-500">
                  وانە هاوبەشەکانی وەک بیرکاری، کوردی، عەرەبی، ئینگلیزی، فیزیا، و جینۆساید لە هەموو بەشەکانی قۆناغی یەکەم لە یەک ڕۆژدا دەبن.
                </div>
              </div>
            </label>

            <label
              v-if="!isPracticalMode"
              class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-3.5"
            >
              <input v-model="syncSameTeacherAll" type="checkbox" class="mt-1 h-4 w-4 rounded text-blue-600" />
              <div>
                <div class="text-sm font-bold text-slate-800">
                  هاوڕۆژکردنی هەموو وانەکانی هەمان مامۆستا لە قۆناغە جیاوازەکاندا (تەنانەت ئەگەر ناوی وانەکان جیاوازیش بن)
                </div>
                <div class="text-sm text-slate-500">
                  بەکاربهێنە ئەگەر دەتەوێت مامۆستاکان تا دەکرێت تەنها یەک ڕۆژ تاقیکردنەوەیان هەبێت بۆ هەموو قۆناغەکانیان.
                </div>
              </div>
            </label>
          </div>

          <!-- Notes & Time Notes -->
          <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
              <div class="flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-800">تێبینییەکانی خوارەوەی خشتە</h4>
                <button
                  type="button"
                  @click="addNote"
                  class="rounded-lg bg-blue-100 px-2.5 py-1 text-sm font-bold text-blue-700 hover:bg-blue-200"
                >
                  + زیادکردن
                </button>
              </div>
              <div v-for="(n, idx) in notes" :key="'n-' + idx" class="flex gap-2">
                <input
                  v-model="notes[idx]"
                  type="text"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                />
                <button
                  type="button"
                  @click="removeNote(idx)"
                  class="rounded-lg px-2 text-red-500 hover:bg-red-100"
                >
                  ✕
                </button>
              </div>
            </div>

            <div class="space-y-2 rounded-xl border border-slate-200 bg-slate-50 p-4">
              <div class="flex items-center justify-between">
                <h4 class="text-sm font-bold text-slate-800">تێبینی کاتی دەستپێکی تاقیکردنەوەکان</h4>
                <button
                  type="button"
                  @click="addTimeNote"
                  class="rounded-lg bg-blue-100 px-2.5 py-1 text-sm font-bold text-blue-700 hover:bg-blue-200"
                >
                  + زیادکردن
                </button>
              </div>
              <div v-for="(tn, idx) in timeNotes" :key="'tn-' + idx" class="flex gap-2">
                <input
                  v-model="timeNotes[idx]"
                  type="text"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus:border-blue-500 focus:outline-none"
                />
                <button
                  type="button"
                  @click="removeTimeNote(idx)"
                  class="rounded-lg px-2 text-red-500 hover:bg-red-100"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Generate Action Footer -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-slate-50 px-5 py-4">
          <div class="text-sm text-slate-600">
            <span class="font-bold text-slate-800">{{ selectedGradeIds.length }}</span> قۆناغ |
            <span class="font-bold text-slate-800">{{ validExamDaysCount }}</span> ڕۆژی بەردەست |
            <span class="font-bold text-slate-800">{{ pairs.length }}</span> جووت وانە
          </div>
          <button
            type="button"
            :disabled="isGenerating"
            @click="generateSchedule(false)"
            :class="[
              'flex items-center gap-2 rounded-xl px-6 py-2.5 text-sm font-bold text-white shadow-md transition disabled:opacity-50',
              isPracticalMode
                ? 'bg-gradient-to-l from-teal-600 to-emerald-600 hover:from-teal-700 hover:to-emerald-700'
                : 'bg-gradient-to-l from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700',
            ]"
          >
            <span v-if="isGenerating">⏳ لە دروستکردندایە...</span>
            <span v-else>{{ isPracticalMode ? '💻 دروستکردنی خشتەی پراکتیکی' : '✨ دروستکردنی خشتە' }}</span>
          </button>
        </div>
      </div>

      <!-- Warnings -->
      <div
        v-if="warnings.length > 0"
        class="rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900"
      >
        <div class="mb-1 font-bold">⚠️ تێبینی لەسەر خشتەکە:</div>
        <ul class="list-disc space-y-1 pr-5 text-sm">
          <li v-for="(w, i) in warnings" :key="i">{{ w }}</li>
        </ul>
      </div>

      <!-- BOTTOM WORKSPACE TABS (خشتەی تاقیکردنەوە / چاودێری / تۆمارەکان) -->
      <div
        v-if="scheduleData"
        class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm"
      >
        <button
          type="button"
          @click="activeOutputTab = 'schedule'"
          :class="[
            'flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-extrabold transition sm:flex-none md:text-base',
            activeOutputTab === 'schedule'
              ? 'bg-slate-900 text-white shadow-sm'
              : 'bg-slate-50 text-slate-700 hover:bg-slate-100',
          ]"
        >
          <span>📅</span>
          <span>خشتەی تاقیکردنەوەکان</span>
          <span
            :class="[
              'rounded-full px-2 py-0.5 text-xs font-bold',
              activeOutputTab === 'schedule' ? 'bg-white/20 text-white' : 'bg-slate-200 text-slate-700',
            ]"
          >
            {{ toKurdishDigits(scheduleData.rows?.length || 0) }} ڕۆژ
          </span>
        </button>

        <button
          type="button"
          @click="activeOutputTab = 'proctoring'"
          :class="[
            'flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-extrabold transition sm:flex-none md:text-base',
            activeOutputTab === 'proctoring'
              ? 'bg-teal-800 text-white shadow-sm'
              : 'bg-slate-50 text-slate-700 hover:bg-teal-50 hover:text-teal-900',
          ]"
        >
          <span>🛡️</span>
          <span>خشتەی چاودێری مامۆستایان</span>
          <span
            :class="[
              'rounded-full px-2 py-0.5 text-xs font-bold',
              activeOutputTab === 'proctoring'
                ? 'bg-white/20 text-white'
                : hasProctoringSchedule
                  ? 'bg-emerald-100 text-emerald-800'
                  : 'bg-slate-200 text-slate-600',
            ]"
          >
            {{ hasProctoringSchedule ? 'ئامادەیە ✓' : 'دروستنەکراوە' }}
          </span>
        </button>

        <button
          type="button"
          @click="activeOutputTab = 'logs'"
          :class="[
            'flex flex-1 items-center justify-center gap-2 rounded-xl px-4 py-3 text-sm font-extrabold transition sm:flex-none md:text-base',
            activeOutputTab === 'logs'
              ? 'bg-indigo-800 text-white shadow-sm'
              : 'bg-slate-50 text-slate-700 hover:bg-indigo-50 hover:text-indigo-900',
          ]"
        >
          <span>📋</span>
          <span>تۆمارەکان</span>
          <span
            :class="[
              'rounded-full px-2 py-0.5 text-xs font-bold',
              activeOutputTab === 'logs' ? 'bg-white/20 text-white' : 'bg-indigo-100 text-indigo-800',
            ]"
          >
            {{ toKurdishDigits(isPracticalMode ? 1 : 5) }} تۆمار
          </span>
        </button>
      </div>

      <!-- GENERATED SCHEDULE PREVIEW & INTERACTIVE EDITOR -->
      <div v-if="scheduleData && activeOutputTab === 'schedule'" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-md">
        <!-- Toolbar -->
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3.5">
          <div class="flex flex-wrap items-center gap-2.5">
            <button
              type="button"
              :disabled="isGenerating"
              @click="generateSchedule(true)"
              class="flex items-center gap-1.5 rounded-xl bg-indigo-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-indigo-700 disabled:opacity-50"
            >
              <span v-if="isGenerating">⏳ لە دروستکردندایە...</span>
              <span v-else>🔄 دووبارە دروستکردنەوە</span>
            </button>

            <label
              class="flex cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-semibold text-slate-700"
            >
              <input v-model="showTeacherNames" type="checkbox" class="h-3.5 w-3.5 rounded text-blue-600" />
              <span>پیشاندانی ناوی مامۆستا (تەنها لێرە)</span>
            </label>

            <span v-if="stats" class="hidden rounded-lg bg-emerald-50 px-2.5 py-1 text-sm font-semibold text-emerald-700 xl:inline-block">
              {{ stats.synced_groups }} گرووپی هاوڕۆژکراو
            </span>

            <span
              v-if="avoidTeacherSameSlot && liveSameSlotAudit.conflicts.length === 0"
              class="rounded-lg border border-teal-200 bg-teal-50 px-2.5 py-1 text-sm font-bold text-teal-800"
            >
              ✓ تاقیگەی مامۆستایان: بێ پێکدادانی هەمان کات
            </span>
            <span
              v-else-if="avoidTeacherSameSlot && liveSameSlotAudit.conflicts.length > 0"
              class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-sm font-bold text-red-700"
            >
              ⚠️ {{ liveSameSlotAudit.conflicts.length }} پێکدادانی مامۆستا لە هەمان کاتدا
            </span>

            <span
              v-if="liveLabCapacityAudit.overflows.length > 0"
              class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-sm font-bold text-amber-800"
            >
              ⚠️ {{ liveLabCapacityAudit.overflows.length }} زیادبوونی سنووری تاقیگە
            </span>

            <template v-if="isPracticalGrid">
              <span
                v-if="livePracticalGridAudit.crossSlotTeachers.length === 0"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-sm font-bold text-emerald-700"
              >
                ✓ عەدالەتی مامۆستایان: بێ دوو کاتی لەسەریەک
              </span>
              <span
                v-else
                class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-sm font-bold text-amber-800"
              >
                ℹ️ {{ livePracticalGridAudit.crossSlotTeachers.length }} مامۆستا لە دوو کاتی هەمان ڕۆژدا
              </span>
            </template>
            <template v-else>
              <span
                v-if="activeTimeGroupsForPreview.length > 1 && liveCrossSlotAudit.conflicts.length === 0"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-sm font-bold text-emerald-700"
              >
                ✓ عەدالەتی مامۆستایان: بێ پێکدادانی دوو کات
              </span>
              <span
                v-else-if="liveCrossSlotAudit.conflicts.length > 0"
                class="rounded-lg border border-red-200 bg-red-50 px-2.5 py-1 text-sm font-bold text-red-700"
              >
                ⚠️ {{ liveCrossSlotAudit.conflicts.length }} پێکدادانی دوو کاتی مامۆستا
              </span>
            </template>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              v-if="hasUnsavedChanges"
              type="button"
              :disabled="isSaving"
              @click="revertChanges"
              class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800 shadow-xs transition hover:bg-amber-100 disabled:opacity-50"
            >
              ↩️ گەڕاندنەوەی گۆڕانکارییەکان
            </button>
            <button
              type="button"
              :disabled="isSaving || !canSaveSchedule"
              :title="!canSaveSchedule ? 'هیچ گۆڕانکارییەک نییە' : ''"
              @click="saveSchedule"
              class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
            >
              {{ isSaving ? 'پاشەکەوت دەکرێت...' : activeScheduleId ? '💾 نوێکردنەوەی پاشەکەوت' : '💾 پاشەکەوتکردنی خشتە' }}
            </button>

            <button
              type="button"
              @click="openPrint"
              class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-slate-900"
            >
              🖨️ پرێنتکردن
            </button>

            <button
              type="button"
              @click="downloadWord"
              class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700"
            >
              📄 داگرتن بە وۆرد
            </button>
          </div>
        </div>

        <!-- Hint Bar -->
        <div class="border-b border-blue-100 bg-blue-50/70 px-5 py-2 text-sm text-blue-800">
          💡 <strong>ئامۆژگاری دەستکاریکردن:</strong> کلیک لەسەر خانەیەک بکە بۆ گۆڕینەوەی شوێنەکەی، یان <kbd class="rounded border border-blue-300 bg-white px-1.5 py-0.5 text-xs font-extrabold text-blue-900">Ctrl</kbd> + <strong>کلیک</strong> بکە بۆ گواستنەوەی چەند وانەیەک یان <strong>هاوجووتکردنی دوو وانە</strong>. دەتوانیت وانەیەک <strong>ڕابکێشیتە سەر وانەیەکی تر</strong> بۆ هاوجووتکردن، یان کلیک لە <strong>✂️</strong> بکەیت بۆ لێککردنەوە. هەروەها بە <strong>ڕاکێشان (Drag)</strong> یان <strong>▶ / ◀</strong> لەسەر ناوی قۆناغ تەواوی ستوونەکە بگوازەرەوە.
        </div>

        <!-- Multi-Selection Floating Action Bar (zero layout shift) -->
        <Transition
          enter-active-class="transition duration-200 ease-out"
          enter-from-class="translate-y-4 opacity-0"
          enter-to-class="translate-y-0 opacity-100"
          leave-active-class="transition duration-150 ease-in"
          leave-from-class="translate-y-0 opacity-100"
          leave-to-class="translate-y-4 opacity-0"
        >
          <div
            v-if="detachingSubject || selectedCells.length > 0"
            class="fixed bottom-5 left-1/2 z-40 flex w-[calc(100%-2rem)] max-w-4xl -translate-x-1/2 flex-wrap items-center justify-between gap-3 rounded-2xl border border-indigo-200 bg-white/95 px-4 py-3 text-sm text-indigo-950 shadow-2xl ring-1 ring-indigo-500/15 backdrop-blur-md"
            dir="rtl"
          >
            <!-- Detach / Re-pair Single Subject Mode -->
            <template v-if="detachingSubject">
              <div class="flex flex-wrap items-center gap-2 font-bold">
                <span class="rounded-lg bg-emerald-600 px-2.5 py-1 text-xs font-extrabold text-white shadow-xs">
                  ↗️ گواستنەوەی تاک وانە
                </span>
                <span class="text-slate-800">
                  کلیک لە هەر وانەیەکی تاک بکە لە هەمان ستووندا بۆ هاوجووتکردنی «<strong>{{ detachingSubject.subjectName }}</strong>» لەگەڵی، یان کلیک لە ڕۆژێکی بەتاڵ بکە
                </span>
              </div>
              <button
                type="button"
                @click="cancelDetachingSubject"
                class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-300"
              >
                ✕ هەڵوەشاندنەوە (Esc)
              </button>
            </template>

            <!-- Normal Selection Mode -->
            <template v-else>
              <div class="flex flex-wrap items-center gap-2 font-bold">
                <span class="rounded-lg bg-indigo-600 px-2.5 py-1 text-xs font-extrabold text-white shadow-xs">
                  {{ toKurdishDigits(selectedCells.length) }} وانە دیاریکراوە
                </span>
                <span class="text-indigo-900">
                  {{
                    canPairSelected
                      ? 'دەتوانیت ئەم دوو وانەیە هاوجووت بکەیت یان بەیەکەوە بیانگوازیتەوە'
                      : canUnpairSelected
                        ? 'دەتوانیت یەکێک لەم دوو وانەیە جیابکەیتەوە و بیخەیتە سەر وانەیەکی تر یان ڕۆژێکی بەتاڵ'
                        : selectedCells.length > 1
                          ? 'کلیک لە هەر ڕۆژێک بکە (یان دوگمەکانی سەرەوە/خوارەوە) بۆ گواستنەوەی هەموویان بەیەکەوە'
                          : 'Ctrl بگرە بۆ دیاریکردنی وانەی تر، یان کلیک لە ڕۆژێکی تر بکە بۆ گواستنەوە'
                  }}
                </span>
              </div>
              <div class="flex flex-wrap items-center gap-2">
                <button
                  v-if="canPairSelected"
                  type="button"
                  @click="pairSelectedCells"
                  class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700"
                >
                  🔗 هاوجووتکردن
                </button>
                <template v-if="canUnpairSelected">
                  <button
                    v-for="item in selectedPairedCellSubjects"
                    :key="'detach-' + item.subIndex"
                    type="button"
                    @click="startDetachingSubject(item.rowIndex, item.gradeId, item.subIndex)"
                    class="rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 text-xs font-bold text-emerald-800 shadow-xs transition hover:bg-emerald-100"
                  >
                    ↗️ جیاکردنەوەی «{{ item.name }}»
                  </button>
                  <button
                    type="button"
                    @click="unpairSelectedCell"
                    class="rounded-lg bg-amber-500 px-3 py-1.5 text-xs font-bold text-slate-950 shadow-xs transition hover:bg-amber-400"
                  >
                    ✂️ لێککردنەوە
                  </button>
                </template>
                <button
                  type="button"
                  :disabled="!canShiftSelectedUp"
                  @click="shiftSelectedCells(-1)"
                  class="rounded-lg border border-indigo-300 bg-indigo-50/70 px-3 py-1.5 text-xs font-bold text-indigo-800 transition hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-40"
                >
                  ▲ بردنە سەرەوە (ڕۆژێک)
                </button>
                <button
                  type="button"
                  :disabled="!canShiftSelectedDown"
                  @click="shiftSelectedCells(1)"
                  class="rounded-lg border border-indigo-300 bg-indigo-50/70 px-3 py-1.5 text-xs font-bold text-indigo-800 transition hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-40"
                >
                  ▼ بردنە خوارەوە (ڕۆژێک)
                </button>
                <button
                  type="button"
                  @click="clearSelectedCells"
                  class="rounded-lg bg-slate-200 px-3 py-1.5 text-xs font-bold text-slate-700 transition hover:bg-slate-300"
                >
                  ✕ هەڵوەشاندنەوە (Esc)
                </button>
              </div>
            </template>
          </div>
        </Transition>

        <!-- Live Same-Slot Teacher Lab Conflict Banner -->
        <div
          v-if="liveSameSlotAudit.conflicts.length > 0"
          class="border-b border-red-200 bg-red-50 px-5 py-3 text-sm text-red-900"
        >
          <div class="mb-1.5 font-extrabold">
            ⚠️ پێکدادانی مامۆستای تاقیگە: ئەم مامۆستایانە لە هەمان کاتدا لە دوو قۆناغی جیاوازدا تاقیکردنەوەیان هەیە (خانەکان بە چوارچێوەی سوور دیاریکراون):
          </div>
          <ul class="space-y-1 pr-4">
            <li v-for="(c, idx) in liveSameSlotAudit.conflicts" :key="'ssc-' + idx">
              <strong>{{ c.day_name }} ({{ c.formatted_date }})</strong> — مامۆستا <strong>{{ c.teacher_name }}</strong>: {{ c.details }}
            </li>
          </ul>
        </div>

        <!-- Live Lab Capacity Overflow Banner -->
        <div
          v-if="liveLabCapacityAudit.overflows.length > 0"
          class="border-b border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900"
        >
          <div class="mb-1.5 font-extrabold">
            ⚠️ ژمارەی تاقیکردنەوە پراکتیکییە هاوکاتەکان لە سنووری تاقیگەکان ({{ toKurdishDigits(maxLabsPerSlot) }} تاقیگە) زیاترە:
          </div>
          <ul class="space-y-1 pr-4">
            <li v-for="(ov, idx) in liveLabCapacityAudit.overflows" :key="'lab-' + idx">
              <strong>{{ ov.day_name }} ({{ ov.formatted_date }})</strong> — کاتژمێر <strong>{{ ov.timeLabel }}</strong>:
              {{ toKurdishDigits(ov.count) }} تاقیکردنەوە (سنوور: {{ toKurdishDigits(ov.limit) }})
            </li>
          </ul>
        </div>

        <!-- Live Cross-Slot Conflict Banner -->
        <div
          v-if="liveCrossSlotAudit.conflicts.length > 0"
          class="border-b border-red-200 bg-red-50 px-5 py-3 text-sm text-red-900"
        >
          <div class="mb-1.5 font-extrabold">
            ⚠️ ئەم مامۆستایانە لە هەمان ڕۆژدا لە دوو کاتی جیاوازدا تاقیکردنەوەیان کەوتووەتە یەک (خانەکان بە چوارچێوەی سوور دیاریکراون):
          </div>
          <ul class="space-y-1 pr-4">
            <li v-for="(c, idx) in liveCrossSlotAudit.conflicts" :key="'csc-' + idx">
              <strong>{{ c.day_name }} ({{ c.formatted_date }})</strong> — مامۆستا <strong>{{ c.teacher_name }}</strong>: {{ c.details }}
            </li>
          </ul>
        </div>

        <!-- Official Document Preview -->
        <div class="p-5">
          <!-- PRACTICAL GRID PREVIEW (Exact format of عەمەلی وەرزی یەکەم.docx) -->
          <template v-if="isPracticalGrid">
            <!-- Live Practical Lab / Teacher Conflict Banner -->
            <div
              v-if="livePracticalGridAudit.labCollisions.length || livePracticalGridAudit.teacherCollisions.length"
              class="mb-4 space-y-2 rounded-xl border-2 border-red-300 bg-red-50 p-3.5 text-sm text-red-900"
            >
              <div v-if="livePracticalGridAudit.labCollisions.length">
                <div class="mb-1 font-extrabold">⚠️ تێکهەڵچوونی تاقیگە (دوو گرووپ لە هەمان کات و هەمان تاقیگەدان):</div>
                <ul class="space-y-0.5 pr-4">
                  <li v-for="(c, idx) in livePracticalGridAudit.labCollisions" :key="'plc-' + idx">
                    <strong>{{ c.dayLabel }}</strong> — کاتژمێر <span dir="ltr" class="font-bold">{{ c.time }}</span> — تاقیگە <span dir="ltr" class="font-bold">{{ c.lab }}</span>: {{ c.details }}
                  </li>
                </ul>
              </div>
              <div v-if="livePracticalGridAudit.teacherCollisions.length">
                <div class="mb-1 font-extrabold">⚠️ تێکهەڵچوونی مامۆستا (یەک مامۆستا دوو وانەی جیاوازی هەیە لە هەمان کاتدا):</div>
                <ul class="space-y-0.5 pr-4">
                  <li v-for="(c, idx) in livePracticalGridAudit.teacherCollisions" :key="'ptc-' + idx">
                    <strong>{{ c.dayLabel }}</strong> — کاتژمێر <span dir="ltr" class="font-bold">{{ c.time }}</span> — مامۆستا <strong>{{ c.teacherName }}</strong>: {{ c.details }}
                  </li>
                </ul>
              </div>
            </div>

            <!-- Gentle Advisory Banner for Practical Teacher Cross-Slot (when unavoidable) -->
            <div
              v-if="avoidTeacherOtherTimeSlot && livePracticalGridAudit.crossSlotTeachers.length > 0"
              class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900"
            >
              <div class="mb-1 font-extrabold">
                ℹ️ تێبینی کاتی سەحکردنی کۆمپیوتەر (ناچاری): ئەم مامۆستایانە لە هەمان ڕۆژدا لە دوو کاتی جیاوازدا تاقیکردنەوەیان کەوتووە:
              </div>
              <ul class="space-y-0.5 pr-4">
                <li v-for="(c, idx) in livePracticalGridAudit.crossSlotTeachers" :key="'pcst-' + idx">
                  <strong>{{ c.dayLabel }}</strong> — مامۆستا <strong>{{ c.teacherName }}</strong>: {{ c.details }}
                </li>
              </ul>
            </div>

            <!-- Helper hint bar -->
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-teal-200 bg-teal-50/70 px-3.5 py-2 text-xs font-bold text-teal-900">
              <span>💡 کلیک لە ناوی وانە بکە بۆ گواستنەوە/ئاڵوگۆڕکردن لە هەمان گرووپدا، و کلیک لە خانەی «کات» یان «LAB تاقیگە» بکە بۆ گۆڕینی کات و تاقیگە.</span>
              <span v-if="selectedPracticalCell" class="rounded-lg bg-amber-200 px-2.5 py-1 text-amber-950">
                خانەیەک هەڵبژێردراوە — کلیک لە ڕۆژێکی تر لە هەمان ستووندا بکە بۆ گواستنەوە (یان دووبارە کلیک بکە بۆ هەڵوەشاندنەوە)
              </span>
            </div>

            <!-- Institute Title (Dark Green #2B4C27) & Green Banner (#C5E0B4) -->
            <div class="mb-3 text-center">
              <h2 class="text-2xl font-extrabold" style="color: #2B4C27;">{{ instituteName }}</h2>
              <div
                class="mt-2 rounded-lg border px-4 py-2 text-base font-extrabold text-slate-900"
                style="background-color: #C5E0B4; border-color: #84A972;"
              >
                {{ title }}
              </div>
            </div>

            <!-- Practical Grid Table -->
            <div class="overflow-x-auto rounded-xl border-2" style="border-color: #1F3864;">
              <table class="w-full border-collapse text-center text-xs md:text-sm">
                <thead>
                  <tr>
                    <th
                      rowspan="2"
                      class="w-24 border border-slate-500 px-1.5 py-2 font-extrabold text-white"
                      style="background-color: #1F3864;"
                    >
                      کات و بەروار
                    </th>
                    <th
                      v-for="(group, gIdx) in scheduleData.header_groups?.groups || []"
                      :key="'phg-' + gIdx"
                      :colspan="group.colspan || 1"
                      class="border border-slate-500 px-2 py-2 font-extrabold"
                      :style="{
                        backgroundColor: group.header_bg || '#DEEAF6',
                        color: group.header_text || '#111827',
                      }"
                    >
                      {{ group.title }}
                    </th>
                  </tr>
                  <tr>
                    <template v-for="(group, gIdx) in scheduleData.header_groups?.groups || []" :key="'pshg-' + gIdx">
                      <th
                        v-for="subCol in group.columns || []"
                        :key="'psc-' + subCol.col_key"
                        class="min-w-[82px] border border-slate-500 border-b-2 px-1.5 py-1.5 font-extrabold"
                        :style="{
                          backgroundColor: subCol.header_bg || subCol.bg_color || '#DEEAF6',
                          color: subCol.header_text || '#111827',
                          borderBottomColor: '#1F3864',
                        }"
                      >
                        {{ subCol.sub_label || subCol.group }}
                      </th>
                    </template>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="(row, rIdx) in scheduleData.rows || []" :key="'prow-' + row.date">
                    <!-- Sub-row 1: Date (top) + Day (below) | Subject Names -->
                    <tr>
                      <td
                        class="border border-slate-500 px-2 py-2 font-extrabold text-white whitespace-nowrap tabular-nums"
                        style="background-color: #1F3864;"
                      >
                        <div dir="ltr" class="leading-tight">{{ formatPracticalRowDate(row) }}</div>
                        <div dir="rtl" class="mt-0.5 leading-tight">{{ row.day_name }}</div>
                      </td>
                      <td
                        v-for="col in scheduleData.columns || []"
                        :key="'psub-' + rIdx + '-' + col.col_key"
                        @click="handlePracticalCellClick(rIdx, col.col_key)"
                        :style="{ backgroundColor: col.bg_color || '#FFFFFF' }"
                        :class="[
                          'cursor-pointer border border-slate-400 px-1.5 py-2 font-extrabold text-slate-900 transition hover:brightness-95',
                          selectedPracticalCell?.rowIndex === rIdx && selectedPracticalCell?.colKey === col.col_key
                            ? 'ring-2 ring-amber-500 ring-inset bg-amber-100!'
                            : isPracticalCellInConflict(rIdx, col.col_key)
                              ? 'ring-2 ring-red-600 ring-inset'
                              : '',
                        ]"
                      >
                        <template v-if="row.cells?.[col.col_key]?.subject_name">
                          <div dir="auto">{{ formatPracticalSubjectName(row.cells[col.col_key].subject_name) }}</div>
                          <div v-if="showTeacherNames && row.cells[col.col_key].teacher_name" class="mt-0.5 text-[11px] font-medium text-slate-600">
                            {{ row.cells[col.col_key].teacher_name }}
                          </div>
                        </template>
                        <span v-else class="text-slate-300">—</span>
                      </td>
                    </tr>
                    <!-- Sub-row 2: کات | Times -->
                    <tr>
                      <td
                        class="border border-slate-500 px-2 py-1.5 font-extrabold text-white"
                        style="background-color: #1F3864;"
                      >
                        کات
                      </td>
                      <td
                        v-for="col in scheduleData.columns || []"
                        :key="'ptime-' + rIdx + '-' + col.col_key"
                        dir="ltr"
                        @click="openPracticalCellEditor(rIdx, col.col_key)"
                        :style="{ backgroundColor: col.bg_color || '#FFFFFF' }"
                        :class="[
                          'border border-slate-400 px-1.5 py-1.5 font-bold text-slate-900 transition',
                          row.cells?.[col.col_key]?.subject_name ? 'cursor-pointer hover:brightness-95' : '',
                          isPracticalCellInConflict(rIdx, col.col_key) ? 'ring-2 ring-red-600 ring-inset' : '',
                        ]"
                        :title="row.cells?.[col.col_key]?.subject_name ? 'کلیک بکە بۆ گۆڕینی کات و تاقیگە' : ''"
                      >
                        {{ row.cells?.[col.col_key]?.time || '' }}
                      </td>
                    </tr>
                    <!-- Sub-row 3: LAB تاقیگە | Labs -->
                    <tr>
                      <td
                        class="border border-slate-500 border-b-2 px-2 py-1.5 font-extrabold text-white"
                        style="background-color: #1F3864; border-bottom-color: #1F3864;"
                      >
                        <span dir="ltr" class="inline-block">LAB</span>
                        &nbsp;
                        <span dir="rtl" class="inline-block">تاقیگە</span>
                      </td>
                      <td
                        v-for="col in scheduleData.columns || []"
                        :key="'plab-' + rIdx + '-' + col.col_key"
                        dir="ltr"
                        @click="openPracticalCellEditor(rIdx, col.col_key)"
                        :style="{ backgroundColor: col.bg_color || '#FFFFFF', borderBottomColor: '#1F3864' }"
                        :class="[
                          'border border-slate-400 border-b-2 px-1.5 py-1.5 font-bold text-slate-800 transition',
                          row.cells?.[col.col_key]?.subject_name ? 'cursor-pointer hover:brightness-95' : '',
                          isPracticalCellInConflict(rIdx, col.col_key) ? 'ring-2 ring-red-600 ring-inset' : '',
                        ]"
                        :title="row.cells?.[col.col_key]?.subject_name ? 'کلیک بکە بۆ گۆڕینی کات و تاقیگە' : ''"
                      >
                        {{ row.cells?.[col.col_key]?.lab || '' }}
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>

            <!-- Red Notes Block (تێبینی/) matching عەمەلی وەرزی یەکەم.docx -->
            <div v-if="notes.filter((n) => n.trim()).length" class="mt-4 space-y-1 text-right text-sm font-extrabold text-red-600">
              <p>تێبینی/</p>
              <p v-for="(n, idx) in notes.filter((x) => x.trim())" :key="'prn-' + idx">
                {{ n }}
              </p>
            </div>

            <!-- Inline Time & Lab Edit Modal -->
            <div
              v-if="editingPracticalCell"
              class="fixed inset-0 z-50 flex items-center justify-center bg-black/40 p-4"
              @click.self="editingPracticalCell = null"
            >
              <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-xl" dir="rtl">
                <h3 class="text-base font-extrabold text-slate-900">دەستکاریکردنی کات و تاقیگە</h3>
                <p class="mt-1 text-xs font-bold text-slate-600">
                  {{ editingPracticalCell.dayLabel }} — {{ editingPracticalCell.colLabel }} — {{ editingPracticalCell.subjectName }}
                </p>

                <div class="mt-4 space-y-3">
                  <div>
                    <label class="mb-1 block text-xs font-bold text-slate-700">کات (بۆ نموونە 3:00، 4:30)</label>
                    <input
                      v-model="editingPracticalCell.time"
                      type="text"
                      dir="ltr"
                      list="practical-time-slots-datalist"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-slate-900 focus:border-teal-500 focus:outline-none"
                    />
                    <datalist id="practical-time-slots-datalist">
                      <option v-for="ts in practicalTimeSlots" :key="'dl-ts-' + ts" :value="ts" />
                    </datalist>
                  </div>
                  <div>
                    <label class="mb-1 block text-xs font-bold text-slate-700">LAB تاقیگە (بۆ نموونە Lab 1، Lab 2، Hall 1)</label>
                    <input
                      v-model="editingPracticalCell.lab"
                      type="text"
                      dir="ltr"
                      list="practical-labs-datalist"
                      class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-bold text-slate-900 focus:border-teal-500 focus:outline-none"
                    />
                    <datalist id="practical-labs-datalist">
                      <option v-for="lb in practicalLabs" :key="'dl-lb-' + lb" :value="lb" />
                    </datalist>
                  </div>
                </div>

                <div class="mt-5 flex justify-end gap-2">
                  <button
                    type="button"
                    @click="editingPracticalCell = null"
                    class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-bold text-slate-700 hover:bg-slate-50"
                  >
                    پاشگەزبوونەوە
                  </button>
                  <button
                    type="button"
                    @click="savePracticalCellEditor"
                    class="rounded-xl bg-teal-600 px-5 py-2 text-sm font-bold text-white hover:bg-teal-700"
                  >
                    پاشەکەوتکردن
                  </button>
                </div>
              </div>
            </div>
          </template>

          <!-- THEORY GRID PREVIEW (Existing 1.docx format) -->
          <template v-else>
          <!-- Institute Header -->
          <div class="mb-4 text-center">
            <h2 class="text-xl font-extrabold text-slate-900">{{ instituteName }}</h2>
            <p class="mt-1 text-sm font-bold text-slate-600">{{ title }}</p>
          </div>

          <!-- Table matching 1.docx -->
          <div class="overflow-x-auto rounded-xl border-2 border-slate-800">
            <table class="w-full border-collapse text-center text-base">
              <thead>
                <tr class="bg-slate-800 text-white">
                  <th
                    :rowspan="scheduleData.header_groups?.has_sub_header ? 2 : 1"
                    class="w-40 border border-slate-600 px-3 py-3.5 text-sm font-bold md:text-base"
                  >
                    ڕۆژ و بەروار
                  </th>
                  <template v-for="(group, gIdx) in scheduleData.header_groups?.groups || []" :key="'hg-' + gIdx">
                    <th
                      v-if="group.colspan > 1"
                      :colspan="group.colspan"
                      draggable="true"
                      @dragstart="onGroupDragStart(gIdx, $event)"
                      @dragover="onGroupDragOver(gIdx, $event)"
                      @drop="onGroupDrop(gIdx, $event)"
                      @dragend="onHeaderDragEnd"
                      title="ڕابکێشە یان دوگمەکانی ▶ / ◀ دابگرە بۆ گواستنەوەی تەواوی قۆناغەکە"
                      :class="[
                        'cursor-grab border border-slate-600 px-2 py-3 text-sm font-bold transition select-none active:cursor-grabbing md:text-base',
                        dragOverHeader?.type === 'group' && dragOverHeader?.groupIdx === gIdx
                          ? 'ring-2 ring-amber-400 ring-inset'
                          : '',
                      ]"
                      :style="
                        group.header_bg
                          ? { backgroundColor: group.header_bg, color: group.header_text || '#111827' }
                          : {}
                      "
                    >
                      <div class="flex items-center justify-between gap-1">
                        <button
                          type="button"
                          :disabled="gIdx === 0"
                          @click.stop="moveHeaderGroupBy(gIdx, -1)"
                          class="rounded px-1.5 py-0.5 text-xs opacity-75 transition hover:bg-black/15 hover:opacity-100 disabled:opacity-20"
                          title="بردنە لای ڕاست"
                        >
                          ▶
                        </button>
                        <span class="flex-1 text-center">{{ group.title }}</span>
                        <button
                          type="button"
                          :disabled="gIdx === (scheduleData.header_groups?.groups?.length || 1) - 1"
                          @click.stop="moveHeaderGroupBy(gIdx, 1)"
                          class="rounded px-1.5 py-0.5 text-xs opacity-75 transition hover:bg-black/15 hover:opacity-100 disabled:opacity-20"
                          title="بردنە لای چەپ"
                        >
                          ◀
                        </button>
                      </div>
                    </th>
                    <th
                      v-else
                      :rowspan="scheduleData.header_groups?.has_sub_header ? 2 : 1"
                      draggable="true"
                      @dragstart="onGroupDragStart(gIdx, $event)"
                      @dragover="onGroupDragOver(gIdx, $event)"
                      @drop="onGroupDrop(gIdx, $event)"
                      @dragend="onHeaderDragEnd"
                      title="ڕابکێشە یان دوگمەکانی ▶ / ◀ دابگرە بۆ گواستنەوەی تەواوی ستوونەکە"
                      :class="[
                        'cursor-grab border border-slate-600 px-2 py-3 text-sm font-bold transition select-none active:cursor-grabbing md:text-base',
                        dragOverHeader?.type === 'group' && dragOverHeader?.groupIdx === gIdx
                          ? 'ring-2 ring-amber-400 ring-inset'
                          : '',
                      ]"
                      :style="
                        group.header_bg
                          ? { backgroundColor: group.header_bg, color: group.header_text || '#111827' }
                          : {}
                      "
                    >
                      <div class="flex items-center justify-between gap-1">
                        <button
                          type="button"
                          :disabled="gIdx === 0"
                          @click.stop="moveHeaderGroupBy(gIdx, -1)"
                          class="rounded px-1.5 py-0.5 text-xs opacity-75 transition hover:bg-black/15 hover:opacity-100 disabled:opacity-20"
                          title="بردنە لای ڕاست"
                        >
                          ▶
                        </button>
                        <span class="flex-1 text-center">{{ group.title }}</span>
                        <button
                          type="button"
                          :disabled="gIdx === (scheduleData.header_groups?.groups?.length || 1) - 1"
                          @click.stop="moveHeaderGroupBy(gIdx, 1)"
                          class="rounded px-1.5 py-0.5 text-xs opacity-75 transition hover:bg-black/15 hover:opacity-100 disabled:opacity-20"
                          title="بردنە لای چەپ"
                        >
                          ◀
                        </button>
                      </div>
                    </th>
                  </template>
                </tr>

                <tr v-if="scheduleData.header_groups?.has_sub_header" class="bg-slate-200 text-slate-800">
                  <template v-for="(group, gIdx) in scheduleData.header_groups?.groups || []" :key="'subg-' + gIdx">
                    <template v-if="group.colspan > 1">
                      <th
                        v-for="(subCol, sIdx) in group.columns"
                        :key="'sc-' + subCol.grade_id"
                        draggable="true"
                        @dragstart="onSubColDragStart(gIdx, sIdx, $event)"
                        @dragover="onSubColDragOver(gIdx, sIdx, $event)"
                        @drop="onSubColDrop(gIdx, sIdx, $event)"
                        @dragend="onHeaderDragEnd"
                        title="ڕابکێشە یان دوگمەکانی ▶ / ◀ دابگرە بۆ گۆڕینی شوێنی بەشەکە"
                        :class="[
                          'cursor-grab border border-slate-400 px-1.5 py-2.5 text-sm font-bold transition select-none active:cursor-grabbing',
                          dragOverHeader?.type === 'subcol' &&
                          dragOverHeader?.groupIdx === gIdx &&
                          dragOverHeader?.subIdx === sIdx
                            ? 'ring-2 ring-amber-500 ring-inset'
                            : '',
                        ]"
                        :style="
                          subCol.header_bg
                            ? { backgroundColor: subCol.header_bg, color: subCol.header_text || '#111827' }
                            : {}
                        "
                      >
                        <div class="flex items-center justify-between gap-0.5">
                          <button
                            type="button"
                            :disabled="sIdx === 0"
                            @click.stop="moveSubColumnBy(gIdx, sIdx, -1)"
                            class="rounded px-1 py-0.5 text-[11px] opacity-70 transition hover:bg-black/15 hover:opacity-100 disabled:opacity-20"
                            title="بردنە لای ڕاست"
                          >
                            ▶
                          </button>
                          <span class="flex-1 text-center">{{ subCol.department_label || subCol.class_name }}</span>
                          <button
                            type="button"
                            :disabled="sIdx === group.columns.length - 1"
                            @click.stop="moveSubColumnBy(gIdx, sIdx, 1)"
                            class="rounded px-1 py-0.5 text-[11px] opacity-70 transition hover:bg-black/15 hover:opacity-100 disabled:opacity-20"
                            title="بردنە لای چەپ"
                          >
                            ◀
                          </button>
                        </div>
                      </th>
                    </template>
                  </template>
                </tr>
              </thead>

              <tbody>
                <tr
                  v-for="(row, rIdx) in scheduleData.rows"
                  :key="row.date"
                  class="even:bg-slate-50/70"
                >
                  <!-- Day & Date Cell with Row Up/Down -->
                  <td
                    @click="handleDayCellClick(rIdx)"
                    :title="selectedCells.length > 0 ? 'کلیک بکە بۆ گواستنەوەی وانە دیاریکراوەکان بۆ ئەم ڕۆژە' : ''"
                    :class="[
                      'border border-slate-300 bg-slate-100/90 px-2.5 py-3 font-bold text-slate-800 transition',
                      selectedCells.length > 0 ? 'cursor-pointer hover:bg-indigo-100' : '',
                    ]"
                  >
                    <div class="flex items-center justify-between gap-1">
                      <div class="flex flex-col gap-0.5" @click.stop>
                        <button
                          type="button"
                          :disabled="rIdx === 0"
                          @click="moveRowExams(rIdx, -1)"
                          class="rounded px-1 text-sm text-slate-500 hover:bg-slate-200 disabled:opacity-20"
                          title="بردنە سەرەوە"
                        >
                          ▲
                        </button>
                        <button
                          type="button"
                          :disabled="rIdx === scheduleData.rows.length - 1"
                          @click="moveRowExams(rIdx, 1)"
                          class="rounded px-1 text-sm text-slate-500 hover:bg-slate-200 disabled:opacity-20"
                          title="بردنە خوارەوە"
                        >
                          ▼
                        </button>
                      </div>
                      <div class="flex-1 text-center">
                        <div class="text-sm font-extrabold text-slate-900 md:text-base">{{ row.day_name }}</div>
                        <div class="mt-0.5 text-sm text-slate-600">{{ row.formatted_date }}</div>
                      </div>
                    </div>
                  </td>

                  <!-- Grade Exam Cells -->
                  <td
                    v-for="col in scheduleData.columns"
                    :key="row.date + '-' + col.grade_id"
                    :draggable="Boolean(row.cells[String(col.grade_id)]?.subjects?.length)"
                    @click="handleCellClick(rIdx, col.grade_id, $event)"
                    @dragstart="onExamCellDragStart(rIdx, col.grade_id, $event)"
                    @dragover="onExamCellDragOver(rIdx, col.grade_id, $event)"
                    @drop="onExamCellDrop(rIdx, col.grade_id, $event)"
                    @dragend="onExamCellDragEnd"
                    @mouseenter="onCellEnter(row.cells[String(col.grade_id)])"
                    @mouseleave="onCellLeave"
                    :style="
                      !(
                        dragOverExamCell?.rowIndex === rIdx &&
                        dragOverExamCell?.gradeId === String(col.grade_id)
                      ) &&
                      !isCellSelected(rIdx, col.grade_id) &&
                      !isCellHighlightedByTeacher(row.cells[String(col.grade_id)]) &&
                      col.bg_color
                        ? { backgroundColor: col.bg_color }
                        : {}
                    "
                    :class="[
                      'group relative cursor-pointer border border-slate-300 p-0 align-middle transition select-none',
                      dragOverExamCell?.rowIndex === rIdx &&
                      dragOverExamCell?.gradeId === String(col.grade_id)
                        ? dragOverExamCell.mode === 'pair'
                          ? 'bg-emerald-100 ring-2 ring-emerald-600 ring-inset'
                          : 'bg-indigo-100 ring-2 ring-indigo-500 ring-inset'
                        : isDetachTargetCell(rIdx, col.grade_id) === 'pair'
                          ? 'ring-2 ring-emerald-500/80 ring-inset hover:bg-emerald-100'
                          : isDetachTargetCell(rIdx, col.grade_id) === 'move'
                            ? 'ring-2 ring-indigo-400/80 ring-inset hover:bg-indigo-100'
                            : isCellSelected(rIdx, col.grade_id)
                              ? 'bg-blue-200 ring-2 ring-blue-600 ring-inset'
                              : isCellHighlightedByTeacher(row.cells[String(col.grade_id)])
                                ? 'bg-amber-200'
                                : isCellInCrossSlotConflict(rIdx, col.grade_id)
                                  ? 'ring-2 ring-red-500 ring-inset hover:brightness-95'
                                  : 'hover:brightness-95',
                    ]"
                  >
                    <template v-if="row.cells[String(col.grade_id)]?.subjects?.length">
                      <div
                        v-if="row.cells[String(col.grade_id)].subjects.length === 1"
                        class="px-2.5 py-3"
                      >
                        <div class="text-sm font-bold text-slate-900 md:text-base">
                          {{ row.cells[String(col.grade_id)].subjects[0].name }}
                        </div>
                        <div
                          v-if="showTeacherNames"
                          class="mt-1 text-sm font-medium text-slate-600"
                        >
                          {{ row.cells[String(col.grade_id)].subjects[0].teacher_name }}
                        </div>
                      </div>

                      <!-- Paired cell (2 subjects stacked cleanly; each subject is individually draggable & detachable) -->
                      <div v-else class="relative divide-y divide-dashed divide-slate-400">
                        <div
                          v-for="(sub, sIdx) in row.cells[String(col.grade_id)].subjects"
                          :key="sub.id"
                          draggable="true"
                          @dragstart.stop="onExamSubjectDragStart(rIdx, col.grade_id, sIdx, $event)"
                          @dragend.stop="onExamCellDragEnd"
                          :class="[
                            'group/sub relative cursor-grab px-2.5 py-2 transition active:cursor-grabbing',
                            detachingSubject?.rowIndex === rIdx &&
                            detachingSubject?.gradeId === String(col.grade_id) &&
                            detachingSubject?.subIndex === sIdx
                              ? 'bg-emerald-200/90 ring-2 ring-emerald-600 ring-inset'
                              : 'hover:bg-black/5',
                          ]"
                        >
                          <button
                            type="button"
                            @click.stop="startDetachingSubject(rIdx, col.grade_id, sIdx)"
                            :title="`جیاکردنەوەی «${sub.name}» بۆ هاوجووتکردن لەگەڵ وانەیەکی تر یان گواستنەوە بۆ ڕۆژێکی بەتاڵ`"
                            class="absolute top-1 left-1 z-10 rounded-md border border-emerald-300 bg-emerald-50/95 px-1.5 py-0.5 text-[11px] font-bold text-emerald-800 opacity-0 shadow-xs transition hover:bg-emerald-200 group-hover/sub:opacity-100"
                          >
                            ↗️
                          </button>
                          <div class="text-sm font-bold text-slate-900 md:text-base">{{ sub.name }}</div>
                          <div v-if="showTeacherNames" class="mt-0.5 text-sm font-medium text-slate-600">
                            {{ sub.teacher_name }}
                          </div>
                        </div>
                      </div>
                    </template>

                    <div v-else class="py-3 text-sm text-slate-300">—</div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Footer Notes Preview -->
          <div class="mt-4 grid grid-cols-1 gap-3 md:grid-cols-12">
            <div
              v-if="notes.filter((n) => n.trim()).length"
              class="rounded-xl border border-slate-200 bg-slate-50 p-3.5 text-sm leading-relaxed text-slate-700 md:col-span-7"
            >
              <p v-for="(n, idx) in notes.filter((x) => x.trim())" :key="'pn-' + idx" class="mb-1 font-semibold">
                {{ n }}
              </p>
            </div>
            <div
              v-if="activeTimeGroupsForPreview.length || timeNotes.filter((n) => n.trim()).length"
              class="rounded-xl border border-blue-200 bg-blue-50/70 p-3.5 text-sm leading-relaxed text-blue-950 md:col-span-5"
            >
              <div class="mb-2 font-extrabold">تێبینی کاتی تاقیکردنەوە:</div>
              <div
                v-for="tg in activeTimeGroupsForPreview"
                :key="'ptg-' + tg.id"
                class="mb-1.5 flex items-center gap-2 font-bold"
              >
                <span
                  class="inline-block h-4 w-4 shrink-0 rounded border border-slate-500"
                  :style="{ backgroundColor: tg.bg_color || '#ffffff' }"
                ></span>
                <span>{{ tg.label }}</span>
              </div>
              <p v-for="(tn, idx) in timeNotes.filter((x) => x.trim())" :key="'ptn-' + idx" class="mb-1 font-semibold">
                • {{ tn }}
              </p>
            </div>
          </div>
          </template>
        </div>
      </div>

      <!-- ==================== PROCTORING (چاودێری مامۆستایان) SECTION ==================== -->
      <div v-if="scheduleData && activeOutputTab === 'proctoring'" class="overflow-hidden rounded-2xl border-2 border-teal-200 bg-white shadow-md">
        <!-- Section Header -->
        <div
          class="flex flex-col gap-3 bg-gradient-to-l from-teal-900 via-emerald-900 to-slate-900 p-5 text-white md:flex-row md:items-center md:justify-between"
        >
          <div class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-xl">🛡️</span>
            <div>
              <h2 class="text-lg font-extrabold md:text-xl">
                {{ isPracticalGrid ? 'خشتەی چاودێری و هاوکاری تاقیکردنەوەی پراکتیکی' : 'خشتەی چاودێری مامۆستایان (دابەشکردنی کەرتەکان)' }}
              </h2>
              <p class="mt-0.5 text-sm text-teal-100">
                {{
                  isPracticalGrid
                    ? 'دابەشکردنی دادپەروەرانەی م.چاودێر و م.هاوکار بەپێی تاقیگە و هۆڵەکانی تاقیکردنەوەی پراکتیکی، بەبێ دانانی مامۆستای بابەت لە کاتی تاقیکردنەوەی خۆیدا'
                    : 'دابەشکردنی دادپەروەرانە بەبێ بەریەککەوتنی تاقیکردنەوەی مامۆستا، بێ دووبارەبوونەوە، و بە لەبەرچاوگرتنی لیژنەی تاقیکردنەوەکان'
                }}
              </p>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-2">
            <button
              type="button"
              @click="showProctoringConfig = !showProctoringConfig"
              class="rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-sm font-bold text-white transition hover:bg-white/20"
            >
              {{ showProctoringConfig ? 'شاردنەوەی ڕێکخستنی چاودێری' : 'ڕێکخستنی چاودێری و لیژنە ⚙️' }}
            </button>
          </div>
        </div>

        <!-- Proctoring Configuration Panel -->
        <div v-if="showProctoringConfig" class="space-y-5 border-b border-slate-200 bg-slate-50/70 p-5">
          <!-- Basic Settings Row -->
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
            <template v-if="isPracticalGrid">
              <div class="rounded-xl border border-teal-200 bg-teal-50/50 p-3.5 sm:col-span-2">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                  <label class="block text-sm font-extrabold text-teal-950">تاقیگە و هۆڵەکانی تاقیکردنەوەی پراکتیکی (خۆکارانە)</label>
                  <span class="rounded-md bg-teal-600 px-2 py-0.5 text-xs font-extrabold text-white">
                    {{ toKurdishDigits(practicalLabsInSchedule.length) }} تاقیگە/هۆڵ
                  </span>
                </div>
                <div class="flex flex-wrap gap-1.5" dir="ltr">
                  <span
                    v-for="labName in practicalLabsInSchedule"
                    :key="'plab-chip-' + labName"
                    class="rounded-lg border border-teal-300 bg-white px-2.5 py-0.5 text-xs font-extrabold text-teal-900"
                  >
                    {{ labName }}
                  </span>
                </div>
                <p class="mt-2 text-xs font-medium text-teal-900">
                  بەپێی ئەو تاقیگە و هۆڵانەی لە خشتەی پراکتیکی دانراون: ١ م.چاودێر بۆ هەر تاقیگە/هۆڵێک + م.هاوکار لەنێو مامۆستا بێبەشکراوەکان لە چاودێری (هەرگیز مامۆستای بابەت نییە).
                </p>
              </div>
            </template>
            <template v-else>
              <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                <div class="mb-1.5 flex items-center justify-between gap-2">
                  <label class="block text-sm font-bold text-slate-700">ژمارەی کەرتەکان (هۆڵەکان)</label>
                  <button
                    v-if="props.roomSummary?.rooms?.length"
                    type="button"
                    @click="syncSectorsFromRooms"
                    title="هاوتاکردنی ژمارە و ناوی کەرتەکان لە بەشی هۆڵەکانەوە (Rooms)"
                    class="rounded-md bg-teal-50 px-2 py-0.5 text-xs font-bold text-teal-700 transition hover:bg-teal-100"
                  >
                    🔄 لە Rooms
                  </button>
                </div>
                <input
                  v-model.number="proctoringSectorsCount"
                  type="number"
                  min="1"
                  max="40"
                  class="w-full rounded-lg border border-slate-300 px-3 py-2 text-center text-sm font-extrabold text-slate-800 focus:border-teal-500 focus:outline-none"
                />
              </div>

              <div class="rounded-xl border border-slate-200 bg-white p-3.5">
                <label class="mb-1.5 block text-sm font-bold text-slate-700">ژمارەی چاودێر بۆ هەر کەرتێک</label>
                <select
                  v-model.number="proctoringProctorsPerSector"
                  class="w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-bold text-slate-800 focus:border-teal-500 focus:outline-none"
                >
                  <option :value="1">١ چاودێر بۆ هەر کەرتێک</option>
                  <option :value="2">٢ چاودێر بۆ هەر کەرتێک</option>
                </select>
              </div>
            </template>

            <label
              class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white p-3.5"
            >
              <div>
                <div class="text-sm font-bold text-slate-800">پێشگری (م.) لە پێش ناو</div>
                <div class="text-sm text-slate-500">بۆ نموونە: م.ئەحمەد</div>
              </div>
              <input v-model="proctoringAddHonorific" type="checkbox" class="h-4 w-4 shrink-0 rounded text-teal-600" />
            </label>

            <label
              class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white p-3.5"
            >
              <div>
                <div class="text-sm font-bold text-slate-800">دوورخستنەوەی دوو کاتی هەمان ڕۆژ</div>
                <div class="text-sm text-slate-500">مامۆستا لە هەردوو کاتدا چاودێر نەبێت</div>
              </div>
              <input v-model="proctoringAvoidSameDayOtherSlot" type="checkbox" class="h-4 w-4 shrink-0 rounded text-teal-600" />
            </label>

            <label
              class="flex cursor-pointer items-center justify-between gap-2 rounded-xl border border-teal-200 bg-teal-50/40 p-3.5"
            >
              <div>
                <div class="text-sm font-bold text-teal-950">چاودێری لە کاتژمێرەکەی تری ڕۆژی تاقیکردنەوە</div>
                <div class="text-sm text-teal-800">لە کاتی تاقیکردنەوەی خۆی دانەنرێت، بەڵام لە کاتەکەی تر ئاساییە دابنرێت</div>
              </div>
              <input v-model="proctoringAllowOtherSlotOnExamDay" type="checkbox" class="h-4 w-4 shrink-0 rounded text-teal-600" />
            </label>
          </div>

          <!-- Exam Committee Selector (لیژنەی تاقیکردنەوەکان) -->
          <div class="rounded-2xl border-2 border-amber-200 bg-amber-50/50 p-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div>
                <h3 class="text-sm font-extrabold text-amber-950">
                  🛡️ دیاریکردنی لیژنەی تاقیکردنەوەکان و مامۆستایانی بەشدار
                </h3>
                <p class="mt-0.5 text-sm text-amber-900">
                  ئەندامانی لیژنە دیاری بکە: تا ژمارەی مامۆستایانی تر بەش بکات، ئەندامانی لیژنە بە هیچ شێوەیەک ناکرێن بە چاودێر (تەنها لە کاتی کەمی مامۆستادا و بە دادپەروەری دادەنرێن).
                </p>
              </div>
              <div class="flex flex-wrap items-center gap-2 text-sm font-bold">
                <span class="rounded-lg bg-emerald-100 px-2.5 py-1 text-emerald-800">
                  چاودێر: {{ regularTeachersCount }}
                </span>
                <span class="rounded-lg bg-amber-200 px-2.5 py-1 text-amber-900">
                  لیژنە: {{ committeeTeacherIds.length }}
                </span>
                <span v-if="excludedTeacherIds.length > 0" :class="isPracticalGrid ? 'rounded-lg bg-indigo-100 px-2.5 py-1 text-indigo-800' : 'rounded-lg bg-red-100 px-2.5 py-1 text-red-700'">
                  {{ isPracticalGrid ? 'م.هاوکار (بێبەش):' : 'بێبەش:' }} {{ excludedTeacherIds.length }}
                </span>
              </div>
            </div>

            <div class="mt-3 flex flex-wrap items-center gap-3">
              <input
                v-model="teacherSearchQuery"
                type="text"
                placeholder="🔍 گەڕان بەدوای ناوی مامۆستا..."
                class="w-full max-w-xs rounded-xl border border-amber-300 bg-white px-3.5 py-2 text-sm focus:border-amber-500 focus:outline-none"
              />
              <label class="flex cursor-pointer items-center gap-2 text-sm font-bold text-amber-950">
                <input v-model="proctoringAvoidCommittee" type="checkbox" class="h-4 w-4 rounded text-amber-600" />
                <span>ئەندامانی لیژنە لە چاودێری دووربخرێنەوە (مەگەر جێگا نەبێت)</span>
              </label>
            </div>

            <div class="mt-3 grid max-h-[260px] grid-cols-1 gap-2 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
              <div
                v-for="t in filteredTeachersForProctoring"
                :key="'pt-' + t.id"
                :class="[
                  'flex items-center justify-between gap-2 rounded-xl border px-3 py-2 transition',
                  committeeTeacherIds.includes(t.id)
                    ? 'border-amber-400 bg-amber-100/90'
                    : excludedTeacherIds.includes(t.id)
                      ? isPracticalGrid
                        ? 'border-indigo-300 bg-indigo-50/80'
                        : 'border-red-200 bg-red-50/70 opacity-65'
                      : 'border-slate-200 bg-white',
                ]"
              >
                <div class="min-w-0 flex-1">
                  <div class="truncate text-sm font-bold text-slate-900">{{ t.name }}</div>
                  <div class="text-xs text-slate-500">
                    <span v-if="committeeTeacherIds.includes(t.id)" class="font-bold text-amber-800">🛡️ لیژنەی تاقیکردنەوە</span>
                    <span v-else-if="excludedTeacherIds.includes(t.id)" :class="isPracticalGrid ? 'font-bold text-indigo-700' : 'font-bold text-red-600'">
                      {{ isPracticalGrid ? '🤝 م.هاوکار (بێبەش لە چاودێری)' : '✕ بێبەش لە چاودێری' }}
                    </span>
                    <span v-else class="text-emerald-700">✓ بەشدار لە چاودێری</span>
                  </div>
                </div>
                <div class="flex shrink-0 items-center gap-1">
                  <button
                    type="button"
                    @click="toggleCommitteeTeacher(t.id)"
                    :title="committeeTeacherIds.includes(t.id) ? 'لابردن لە لیژنە' : 'زیادکردن بۆ لیژنە'"
                    :class="[
                      'rounded-lg px-2 py-1 text-sm font-bold transition',
                      committeeTeacherIds.includes(t.id)
                        ? 'bg-amber-600 text-white hover:bg-amber-700'
                        : 'border border-amber-300 bg-amber-50 text-amber-800 hover:bg-amber-200',
                    ]"
                  >
                    لیژنە
                  </button>
                  <button
                    type="button"
                    @click="toggleExcludedTeacher(t.id)"
                    :title="excludedTeacherIds.includes(t.id) ? 'گەڕاندنەوە بۆ چاودێری' : isPracticalGrid ? 'دیاریکردن وەک م.هاوکار (بێبەش لە چاودێری)' : 'بێبەشکردن (مۆڵەت/بەشدارنییە)'"
                    :class="[
                      'rounded-lg px-1.5 py-1 text-sm font-bold transition',
                      excludedTeacherIds.includes(t.id)
                        ? isPracticalGrid
                          ? 'bg-indigo-600 text-white hover:bg-indigo-700'
                          : 'bg-red-600 text-white hover:bg-red-700'
                        : isPracticalGrid
                          ? 'border border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100'
                          : 'border border-slate-200 bg-slate-100 text-slate-500 hover:bg-red-100 hover:text-red-600',
                    ]"
                  >
                    {{ isPracticalGrid ? 'هاوکار' : '✕' }}
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Proctoring Notes Editor -->
          <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="mb-2 flex items-center justify-between">
              <h4 class="text-sm font-bold text-slate-800">تێبینییەکانی خوارەوەی خشتەی چاودێری</h4>
              <button
                type="button"
                @click="addProctoringNote"
                class="rounded-lg bg-teal-100 px-2.5 py-1 text-sm font-bold text-teal-800 hover:bg-teal-200"
              >
                + زیادکردن
              </button>
            </div>
            <div class="space-y-2">
              <div v-for="(pn, idx) in proctoringNotes" :key="'prn-' + idx" class="flex gap-2">
                <input
                  v-model="proctoringNotes[idx]"
                  type="text"
                  class="w-full rounded-lg border border-slate-300 px-3 py-1.5 text-sm focus:border-teal-500 focus:outline-none"
                />
                <button
                  type="button"
                  @click="removeProctoringNote(idx)"
                  class="rounded-lg px-2 text-red-500 hover:bg-red-100"
                >
                  ✕
                </button>
              </div>
            </div>
          </div>

          <!-- Generate Proctoring Action -->
          <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="text-sm text-slate-600">
              <template v-if="isPracticalGrid">
                <span class="font-bold text-slate-800">{{ toKurdishDigits(practicalLabsInSchedule.length) }}</span> تاقیگە/هۆڵ لە خشتەی پراکتیکی |
              </template>
              <template v-else>
                <span class="font-bold text-slate-800">{{ proctoringSectorsCount }}</span> کەرت ×
                <span class="font-bold text-slate-800">{{ proctoringProctorsPerSector }}</span> چاودێر |
              </template>
              مامۆستای بەردەست (بێجگە لە لیژنە): <span class="font-bold text-emerald-700">{{ regularTeachersCount }}</span>
            </div>
            <button
              type="button"
              :disabled="isGeneratingProctoring"
              @click="generateProctoring(false)"
              class="flex items-center gap-2 rounded-xl bg-gradient-to-l from-teal-600 to-emerald-600 px-6 py-2.5 text-sm font-bold text-white shadow-md transition hover:from-teal-700 hover:to-emerald-700 disabled:opacity-50"
            >
              <span v-if="isGeneratingProctoring">⏳ لە دروستکردندایە...</span>
              <span v-else>✨ دروستکردنی خشتەی چاودێری</span>
            </button>
          </div>
        </div>

        <!-- Proctoring Warnings -->
        <div
          v-if="proctoringWarnings.length > 0"
          class="border-b border-amber-200 bg-amber-50 px-5 py-3 text-sm text-amber-900"
        >
          <div class="mb-1 font-extrabold">⚠️ تێبینییەکانی چاودێری:</div>
          <ul class="list-disc space-y-1 pr-5">
            <li v-for="(pw, idx) in proctoringWarnings" :key="'pw-' + idx">{{ pw }}</li>
          </ul>
        </div>

        <!-- Proctoring Preview & Editor -->
        <div v-if="hasProctoringSchedule" class="p-5">
          <!-- Proctoring Toolbar -->
          <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                :disabled="isGeneratingProctoring"
                @click="generateProctoring(true)"
                class="flex items-center gap-1.5 rounded-xl bg-teal-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-teal-700 disabled:opacity-50"
              >
                <span v-if="isGeneratingProctoring">⏳ لە دروستکردندایە...</span>
                <span v-else>🔄 دووبارە دروستکردنەوە</span>
              </button>

              <button
                type="button"
                @click="showFairnessReport = !showFairnessReport"
                class="rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-bold text-slate-700 transition hover:bg-slate-50"
              >
                📊 {{ showFairnessReport ? 'شاردنەوەی ڕاپۆرتی دادپەروەری' : 'ڕاپۆرتی دادپەروەری مامۆستایان' }}
              </button>

              <span
                v-if="proctoringStats && proctoringStats.regular_max_shifts !== undefined"
                class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1.5 text-sm font-bold text-emerald-800"
              >
                ✓ دادپەروەری: {{ toKurdishDigits(proctoringStats.regular_min_shifts) }} تا {{ toKurdishDigits(proctoringStats.regular_max_shifts) }} چاودێری بۆ هەر مامۆستایەک
              </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
              <button
                v-if="hasUnsavedChanges"
                type="button"
                :disabled="isSaving"
                @click="revertChanges"
                class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800 shadow-xs transition hover:bg-amber-100 disabled:opacity-50"
              >
                ↩️ گەڕاندنەوەی گۆڕانکارییەکان
              </button>
              <button
                type="button"
                :disabled="isSaving || !canSaveSchedule"
                :title="!canSaveSchedule ? 'هیچ گۆڕانکارییەک نییە' : ''"
                @click="saveSchedule"
                class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
              >
                {{ isSaving ? 'پاشەکەوت دەکرێت...' : '💾 پاشەکەوتکردن' }}
              </button>
              <button
                type="button"
                @click="openProctoringPrint"
                class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-slate-900"
              >
                🖨️ پرێنتکردنی چاودێری
              </button>
              <button
                type="button"
                @click="downloadProctoringWord"
                class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700"
              >
                📄 داگرتنی چاودێری (وۆرد)
              </button>
            </div>
          </div>

          <!-- Time Slot Tabs (if multiple time slots) -->
          <div v-if="!isPracticalProctoring && proctoringData.tables?.length > 1" class="mb-4 flex flex-wrap gap-2">
            <button
              v-for="(tbl, idx) in proctoringData.tables"
              :key="'ptab-' + tbl.slot_id"
              type="button"
              @click="activeProctoringSlotIdx = idx"
              :class="[
                'rounded-xl border-2 px-4 py-2 text-sm font-extrabold transition',
                activeProctoringSlotIdx === idx
                  ? 'border-teal-600 bg-teal-50 text-teal-900 shadow-xs'
                  : 'border-slate-200 bg-white text-slate-600 hover:border-teal-300',
              ]"
            >
              🕒 {{ tbl.title }}
            </button>
          </div>

          <!-- Fairness Summary Report -->
          <div
            v-if="showFairnessReport && (proctoringStats?.teacher_summary?.length || proctoringData?.teacher_summary?.length)"
            class="mb-5 overflow-hidden rounded-xl border border-slate-200 bg-slate-50 p-4"
          >
            <h4 class="mb-3 text-sm font-extrabold text-slate-800">📊 ڕاپۆرتی دادپەروەری دابەشکردنی چاودێری مامۆستایان</h4>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
              <div
                v-for="ts in (proctoringStats?.teacher_summary || proctoringData?.teacher_summary || [])"
                :key="'ts-' + ts.id"
                @mouseenter="hoveredProctorTeacherId = ts.id"
                @mouseleave="hoveredProctorTeacherId = null"
                :class="[
                  'flex items-center justify-between rounded-xl border px-3 py-2 text-sm transition',
                  ts.is_helper_pool
                    ? 'border-indigo-300 bg-indigo-50/70'
                    : ts.is_committee
                      ? 'border-amber-300 bg-amber-50'
                      : 'border-slate-200 bg-white hover:border-teal-400',
                ]"
              >
                <div>
                  <div class="font-bold text-slate-900">{{ ts.display_name }}</div>
                  <div class="text-xs text-slate-500">
                    <span v-if="ts.is_helper_pool" class="font-bold text-indigo-700">🤝 م.هاوکار • </span>
                    <span v-else-if="ts.is_committee" class="font-bold text-amber-700">🛡️ لیژنە • </span>
                    تاقیکردنەوەی خۆی: {{ toKurdishDigits(ts.exam_days_count) }} ڕۆژ
                  </div>
                </div>
                <div class="flex shrink-0 flex-col items-end gap-1">
                  <span
                    v-if="!ts.is_helper_pool || ts.total_shifts > 0"
                    :class="[
                      'rounded-lg px-2.5 py-1 text-sm font-extrabold',
                      ts.is_committee
                        ? ts.total_shifts > 0
                          ? 'bg-amber-200 text-amber-900'
                          : 'bg-slate-200 text-slate-600'
                        : 'bg-teal-100 text-teal-900',
                    ]"
                  >
                    {{ toKurdishDigits(ts.total_shifts) }} چاودێری
                  </span>
                  <span
                    v-if="ts.is_helper_pool || ts.helper_shifts > 0"
                    class="rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-extrabold text-indigo-800"
                  >
                    {{ toKurdishDigits(ts.helper_shifts) }} هاوکاری
                  </span>
                </div>
              </div>
            </div>
          </div>

          <!-- Practical Proctoring 5-Row-Per-Day Table -->
          <div v-if="isPracticalProctoring">
            <!-- Helper hint bar -->
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-teal-200 bg-teal-50/70 px-3.5 py-2 text-xs font-bold text-teal-900">
              <span>💡 کلیک لە دوو خانەی «م.چاودێر» لە هەمان ڕۆژ و هەمان کات بکە بۆ گۆڕینەوەی چاودێرەکان. ماوس بخەرە سەر هەر ناوێک بۆ بینینی هەموو نۆبەکانی ئەو مامۆستایە.</span>
              <span v-if="selectedPracticalProctorCell" class="rounded-lg bg-amber-200 px-2.5 py-1 text-amber-950">
                چاودێرێک هەڵبژێردراوە ({{ selectedPracticalProctorCell.lab }} — {{ selectedPracticalProctorCell.time }}) — کلیک لە تاقیگەیەکی تری هەمان کات بکە بۆ گۆڕینەوە
              </span>
            </div>

            <!-- Institute Title (#2B4C27) & Green Banner (#C5E0B4) with red چاودێری -->
            <div class="mb-3 text-center">
              <h2 class="text-2xl font-extrabold" style="color: #2B4C27;">{{ instituteName }}</h2>
              <div
                class="mt-2 rounded-lg border px-4 py-2 text-base font-extrabold text-slate-900"
                style="background-color: #C5E0B4; border-color: #84A972;"
              >
                <span>{{ practicalProctoringTitleParts.before }}</span>
                <span v-if="practicalProctoringTitleParts.highlight" class="text-red-600">{{ practicalProctoringTitleParts.highlight }}</span>
                <span>{{ practicalProctoringTitleParts.after }}</span>
              </div>
            </div>

            <!-- 5-Row-Per-Day Practical Proctoring Table -->
            <div class="overflow-x-auto rounded-xl border-2" style="border-color: #1F3864;">
              <table class="w-full border-collapse text-center text-xs md:text-sm">
                <thead>
                  <tr>
                    <th
                      rowspan="2"
                      class="w-24 border border-slate-500 px-1.5 py-2 font-extrabold text-white"
                      style="background-color: #1F3864;"
                    >
                      کات و بەروار
                    </th>
                    <th
                      v-for="(group, gIdx) in proctoringData.header_groups?.groups || []"
                      :key="'pphg-' + gIdx"
                      :colspan="group.colspan || 1"
                      class="border border-slate-500 px-2 py-2 font-extrabold"
                      :style="{
                        backgroundColor: group.header_bg || '#DEEAF6',
                        color: group.header_text || '#111827',
                      }"
                    >
                      {{ group.title }}
                    </th>
                  </tr>
                  <tr>
                    <template v-for="(group, gIdx) in proctoringData.header_groups?.groups || []" :key="'ppshg-' + gIdx">
                      <th
                        v-for="subCol in group.columns || []"
                        :key="'ppsc-' + subCol.col_key"
                        class="min-w-[82px] border border-slate-500 border-b-2 px-1.5 py-1.5 font-extrabold"
                        :style="{
                          backgroundColor: subCol.header_bg || subCol.bg_color || '#DEEAF6',
                          color: subCol.header_text || '#111827',
                          borderBottomColor: '#1F3864',
                        }"
                      >
                        {{ subCol.sub_label || subCol.group }}
                      </th>
                    </template>
                  </tr>
                </thead>
                <tbody>
                  <template v-for="(row, rIdx) in proctoringData.rows || []" :key="'pprow-' + row.date">
                    <!-- Sub-row 1: Date (top) + Day (below) | Subject Names -->
                    <tr>
                      <td
                        class="border border-slate-500 px-2 py-1.5 font-extrabold text-white whitespace-nowrap tabular-nums"
                        style="background-color: #1F3864;"
                      >
                        <div dir="ltr" class="leading-tight">{{ formatPracticalRowDate(row) }}</div>
                        <div dir="rtl" class="mt-0.5 leading-tight">{{ row.day_name }}</div>
                      </td>
                      <td
                        v-for="col in proctoringData.columns || []"
                        :key="'ppsub-' + rIdx + '-' + col.col_key"
                        :style="{ backgroundColor: col.bg_color || '#FFFFFF' }"
                        class="border border-slate-400 px-1.5 py-1.5 font-extrabold text-slate-900"
                      >
                        <div v-if="row.cells?.[col.col_key]?.subject_name" dir="auto">
                          {{ formatPracticalSubjectName(row.cells[col.col_key].subject_name) }}
                        </div>
                        <span v-else class="text-slate-300">—</span>
                      </td>
                    </tr>
                    <!-- Sub-row 2: کات | Times -->
                    <tr>
                      <td
                        class="border border-slate-500 px-2 py-1 font-extrabold text-white"
                        style="background-color: #1F3864;"
                      >
                        کات
                      </td>
                      <td
                        v-for="col in proctoringData.columns || []"
                        :key="'pptime-' + rIdx + '-' + col.col_key"
                        dir="ltr"
                        :style="{ backgroundColor: col.bg_color || '#FFFFFF' }"
                        class="border border-slate-400 px-1.5 py-1 font-bold text-slate-900"
                      >
                        {{ row.cells?.[col.col_key]?.time || '' }}
                      </td>
                    </tr>
                    <!-- Sub-row 3: تاقیگە LAB | Labs -->
                    <tr>
                      <td
                        class="border border-slate-500 px-2 py-1 font-extrabold text-white"
                        style="background-color: #1F3864;"
                      >
                        <span dir="ltr" class="inline-block">LAB</span>
                        &nbsp;
                        <span dir="rtl" class="inline-block">تاقیگە</span>
                      </td>
                      <td
                        v-for="col in proctoringData.columns || []"
                        :key="'pplab-' + rIdx + '-' + col.col_key"
                        dir="ltr"
                        :style="{ backgroundColor: col.bg_color || '#FFFFFF' }"
                        class="border border-slate-400 px-1.5 py-1 font-bold text-slate-800"
                      >
                        {{ row.cells?.[col.col_key]?.lab || '' }}
                      </td>
                    </tr>
                    <!-- Sub-row 4: م.چاودێر | Assigned Proctor (clickable to swap within same day & time) -->
                    <tr>
                      <td
                        class="border border-slate-500 px-2 py-1.5 font-extrabold text-white whitespace-nowrap"
                        style="background-color: #1F3864;"
                      >
                        م.چاودێر
                      </td>
                      <td
                        v-for="col in proctoringData.columns || []"
                        :key="'ppproc-' + rIdx + '-' + col.col_key"
                        @click="handlePracticalProctorCellClick(rIdx, col.col_key)"
                        @mouseenter="hoveredProctorTeacherId = row.cells?.[col.col_key]?.proctor_id || null"
                        @mouseleave="hoveredProctorTeacherId = null"
                        :title="row.cells?.[col.col_key]?.proctor_raw_name || row.cells?.[col.col_key]?.proctor_name || ''"
                        :class="[
                          'border border-slate-400 px-1.5 py-1.5 font-extrabold transition select-none',
                          row.cells?.[col.col_key]?.proctor_name ? 'cursor-pointer' : '',
                          selectedPracticalProctorCell?.rowIdx === rIdx &&
                          selectedPracticalProctorCell?.time === row.cells?.[col.col_key]?.time &&
                          selectedPracticalProctorCell?.lab === row.cells?.[col.col_key]?.lab
                            ? 'bg-teal-200 ring-2 ring-teal-600 ring-inset text-teal-950'
                            : hoveredProctorTeacherId && row.cells?.[col.col_key]?.proctor_id === hoveredProctorTeacherId
                              ? 'bg-amber-100 text-slate-900'
                              : row.cells?.[col.col_key]?.proctor_is_committee
                                ? 'bg-amber-50/70 text-amber-900 hover:bg-teal-50'
                                : 'bg-white text-slate-900 hover:bg-teal-50',
                        ]"
                      >
                        <template v-if="row.cells?.[col.col_key]?.proctor_name">
                          <span>{{ formatShortProctorName(row.cells[col.col_key].proctor_name) }}</span>
                          <span
                            v-if="row.cells[col.col_key].proctor_is_committee"
                            class="mr-0.5 text-xs"
                            title="ئەندامی لیژنەی تاقیکردنەوەکان"
                          >🛡️</span>
                        </template>
                      </td>
                    </tr>
                    <!-- Sub-row 5: م.هاوکار | Subject Teacher (merged horizontally across consecutive same-helper columns, empty for Halls) -->
                    <tr>
                      <td
                        class="border border-slate-500 border-b-2 px-2 py-1.5 font-extrabold text-white whitespace-nowrap"
                        style="background-color: #1F3864; border-bottom-color: #1F3864;"
                      >
                        م.هاوکار
                      </td>
                      <td
                        v-for="span in getPracticalHelperSpans(row, proctoringData.columns)"
                        :key="'pphelp-' + rIdx + '-' + span.key"
                        :colspan="span.colspan"
                        @mouseenter="hoveredProctorTeacherId = span.helper_id || null"
                        @mouseleave="hoveredProctorTeacherId = null"
                        :title="span.helper_raw_name || span.helper_name || ''"
                        :style="{ borderBottomColor: '#1F3864' }"
                        :class="[
                          'border border-slate-400 border-b-2 px-1.5 py-1.5 font-bold transition',
                          hoveredProctorTeacherId && span.helper_id === hoveredProctorTeacherId
                            ? 'bg-amber-100 text-slate-900'
                            : 'bg-white text-slate-800',
                        ]"
                      >
                        {{ span.helper_name ? formatShortProctorName(span.helper_name) : '' }}
                      </td>
                    </tr>
                  </template>
                </tbody>
              </table>
            </div>

            <!-- Red Notes Block (تێبینی/) -->
            <div v-if="proctoringNotes.filter((n) => n.trim()).length" class="mt-4 space-y-1 text-right text-sm font-extrabold text-red-600">
              <p>تێبینی/</p>
              <p v-for="(pn, idx) in proctoringNotes.filter((x) => x.trim())" :key="'pprn-' + idx">
                {{ pn }}
              </p>
            </div>
          </div>

          <!-- Active Proctoring Table (Theory) -->
          <div v-else-if="activeProctoringTable">
            <div class="mb-3 text-center">
              <h3 class="text-lg font-extrabold text-slate-900">{{ activeProctoringTable.title }}</h3>
              <p class="mt-0.5 text-sm text-slate-500">
                💡 کلیک لە دوو خانەی هەمان ڕۆژ بکە بۆ گۆڕینەوەی کەرتی مامۆستاکان. ماوس بخەرە سەر هەر ناوێک بۆ بینینی هەموو ڕۆژەکانی ئەو مامۆستایە.
              </p>
            </div>

            <div class="overflow-x-auto rounded-xl border-2 border-slate-800">
              <table class="w-full border-collapse text-center text-base">
                <thead>
                  <tr class="bg-slate-800 text-white">
                    <th class="w-24 border border-slate-600 px-3 py-3.5 text-sm font-bold md:text-base">کەرتەکان</th>
                    <th
                      v-for="day in activeProctoringTable.days"
                      :key="'pd-' + day.date"
                      class="border border-slate-600 px-2.5 py-3 text-sm font-bold md:text-base"
                      :style="
                        activeProctoringTable.header_bg
                          ? {
                              backgroundColor: activeProctoringTable.header_bg,
                              color: activeProctoringTable.header_text || '#111827',
                            }
                          : {}
                      "
                    >
                      <div>{{ day.day_name }}</div>
                      <div class="mt-0.5 text-sm font-semibold opacity-90">{{ day.formatted_date }}</div>
                    </th>
                  </tr>
                </thead>
                <tbody>
                  <tr
                    v-for="sector in activeProctoringTable.sectors"
                    :key="'psec-' + sector.number"
                    class="even:bg-slate-50/70"
                  >
                    <td class="border border-slate-300 bg-slate-100 px-3 py-3 text-base font-extrabold text-slate-900">
                      {{ sector.label }}
                    </td>
                    <td
                      v-for="day in activeProctoringTable.days"
                      :key="'pcell-' + sector.number + '-' + day.date"
                      @click="handleProctorCellClick(activeProctoringSlotIdx, sector.number, day.date)"
                      @mouseenter="
                        hoveredProctorTeacherId =
                          getProctorCellEntries(activeProctoringTable, sector.number, day.date)[0]?.teacher_id || null
                      "
                      @mouseleave="hoveredProctorTeacherId = null"
                      :class="[
                        'cursor-pointer border border-slate-300 px-2.5 py-2.5 align-middle transition select-none',
                        selectedProctorCell &&
                        selectedProctorCell.tableIdx === activeProctoringSlotIdx &&
                        selectedProctorCell.sectorNum === sector.number &&
                        selectedProctorCell.date === day.date
                          ? 'bg-teal-200 ring-2 ring-teal-600 ring-inset'
                          : isProctorCellHighlighted(getProctorCellEntries(activeProctoringTable, sector.number, day.date))
                            ? 'bg-amber-100'
                            : 'hover:bg-teal-50/70',
                      ]"
                    >
                      <template v-if="getProctorCellEntries(activeProctoringTable, sector.number, day.date).length">
                        <div
                          v-for="(entry, eIdx) in getProctorCellEntries(activeProctoringTable, sector.number, day.date)"
                          :key="'pe-' + entry.teacher_id + '-' + eIdx"
                          :title="entry.raw_name || entry.name"
                          :class="[
                            'text-sm font-bold md:text-base',
                            eIdx > 0 ? 'mt-1.5 border-t border-dashed border-slate-300 pt-1.5' : '',
                            entry.is_committee ? 'text-amber-800' : 'text-slate-900',
                          ]"
                        >
                          {{ formatShortProctorName(entry.name) }}
                          <span v-if="entry.is_committee" class="text-sm" title="ئەندامی لیژنەی تاقیکردنەوەکان">🛡️</span>
                        </div>
                      </template>
                      <span v-else class="text-sm text-slate-300">—</span>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>

            <!-- Proctoring Notes Preview -->
            <div
              v-if="proctoringNotes.filter((n) => n.trim()).length"
              class="mt-4 rounded-xl border border-teal-200 bg-teal-50/60 p-3.5 text-sm leading-relaxed text-slate-800"
            >
              <div class="mb-1 font-extrabold text-teal-950">تێبینی:</div>
              <p v-for="(pn, idx) in proctoringNotes.filter((x) => x.trim())" :key="'ppn-' + idx" class="mb-0.5 font-semibold">
                • {{ pn }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <!-- ==================== LOGS & RECORDS TAB (تۆمارەکان) ==================== -->
      <div v-if="scheduleData && activeOutputTab === 'logs'" class="space-y-5">
        <!-- PRACTICAL EXAMS: ONLY Student Absence Register (تۆماری نەهاتنی خوێندکاران) by Time Slot -->
        <template v-if="isPracticalMode">
          <div class="overflow-hidden rounded-2xl border-2 border-emerald-200 bg-emerald-50/40 shadow-md">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-200 bg-gradient-to-l from-emerald-800 via-green-800 to-slate-900 px-5 py-4 text-white">
              <div class="flex items-center gap-3">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">📌</span>
                <div>
                  <h2 class="text-lg font-extrabold md:text-xl">تۆماری نەهاتنی خوێندکاران (پراکتیکی)</h2>
                  <p class="mt-0.5 text-sm text-emerald-100 md:text-base">
                    بەرگی فەرمی + پەڕەی ڕۆژانەی A4 درێژی بە تاقیگەکان، تاقیکردنەوە، قۆناغ و گروپ، م.چاودێر، خوێندکاری نەهاتوو و واژۆی وەرگر — بەپێی کات
                  </p>
                </div>
              </div>
              <span
                class="rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-sm font-bold text-emerald-50"
              >
                {{ isPracticalProctoring ? 'ناوی م.چاودێر لە خشتەی چاودێری دەخوێنرێتەوە ✓' : 'بەبێ خشتەی چاودێری خانەی م.چاودێر بەتاڵ دەبێت' }}
              </span>
            </div>

            <div v-if="practicalAbsenceTimeSlots.length > 0" class="space-y-3 p-5">
              <!-- All Time Slots Together -->
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white p-4">
                <div>
                  <div class="text-base font-extrabold text-slate-900">
                    هەموو کاتەکان بەیەکەوە ({{ toKurdishDigits(practicalAbsenceTimeSlots.length) }} کات — {{ toKurdishDigits(practicalAbsenceTimeSlots.reduce((acc, s) => acc + s.total_pages, 0)) }} پەڕە لەگەڵ بەرگ)
                  </div>
                  <div class="mt-0.5 text-sm text-slate-600">
                    هەر کاتێک بەرگێکی سەربەخۆ + پەڕەیەک بۆ هەر ڕۆژێکی تاقیکردنەوەکە
                  </div>
                </div>
                <button
                  type="button"
                  :disabled="isSaving"
                  @click="openPracticalAbsenceLogPrint(null)"
                  class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-800 disabled:opacity-50 md:text-base"
                >
                  🖨️ پرێنتکردنی هەموو کاتەکان
                </button>
              </div>

              <!-- Individual Time Slot Cards -->
              <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="slot in practicalAbsenceTimeSlots"
                  :key="'prac-abs-' + slot.time"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 shadow-2xs"
                >
                  <div>
                    <div class="text-base font-extrabold text-slate-900">🕒 کاتژمێر ( {{ slot.time_display }} )</div>
                    <div class="mt-0.5 text-sm text-slate-600">
                      بەرگ + {{ toKurdishDigits(slot.days_count) }} ڕۆژ ({{ toKurdishDigits(slot.total_pages) }} پەڕە)
                    </div>
                  </div>
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="openPracticalAbsenceLogPrint(slot.time)"
                    class="rounded-xl bg-[#1e3a5f] px-5 py-2.5 text-sm font-bold text-white transition hover:bg-[#162d4a] disabled:opacity-50"
                  >
                    🖨️ پرێنت
                  </button>
                </div>
              </div>
            </div>

            <div v-else class="bg-white p-5 text-center text-base font-semibold text-slate-600">
              هیچ تاقیکردنەوەیەکی پراکتیکی لە خشتەکەدا نییە.
            </div>
          </div>
        </template>

        <!-- THEORY EXAMS: Full Suite of Logs & Covers -->
        <template v-else>
        <!-- 1. Proctor Booklet Handover Log (تۆماری پێدان و وەرگرتنەوەی دەفتەر لە م.چاودێر) -->
        <div class="overflow-hidden rounded-2xl border-2 border-indigo-200 bg-indigo-50/50 shadow-md">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-indigo-200 bg-indigo-900 px-5 py-4 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">📋</span>
              <div>
                <h3 class="text-lg font-extrabold md:text-xl">تۆماری پێدان و وەرگرتنەوەی دەفتەر لە م.چاودێر</h3>
                <p class="mt-0.5 text-sm text-indigo-100 md:text-base">
                  بۆ هەموو ڕۆژەکانی تاقیکردنەوە و هەردوو کاتەکە (هەر ڕۆژێک لە پەڕەیەکی سەربەخۆی A4 درێژی بەپێی خشتەی تاقیکردنەوە و چاودێری)
                </p>
              </div>
            </div>
            <div v-if="proctoringData && proctoringData.tables?.length" class="flex flex-wrap items-center gap-2">
              <button
                type="button"
                @click="showSectorGradesEditor = !showSectorGradesEditor"
                class="flex items-center gap-1.5 rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20"
              >
                <span>{{ showSectorGradesEditor ? 'شاردنەوەی قۆناغی کەرتەکان' : '🎯 دیاریکردنی قۆناغی هەر کەرتێک' }}</span>
                <span
                  v-if="totalSectorGradeExclusionsCount > 0"
                  class="rounded-full bg-amber-400 px-2 py-0.5 text-xs font-extrabold text-slate-900"
                >
                  {{ toKurdishDigits(totalSectorGradeExclusionsCount) }}
                </span>
              </button>
              <button
                type="button"
                @click="showSectorNamesEditor = !showSectorNamesEditor"
                class="rounded-xl border border-white/25 bg-white/10 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-white/20"
              >
                {{ showSectorNamesEditor ? 'شاردنەوەی ناوی کەرتەکان' : '✏️ گۆڕینی ناوی کەرتەکان (وەک Lab 4، ICT)' }}
              </button>
            </div>
          </div>

          <template v-if="proctoringData && proctoringData.tables?.length">
            <!-- Optional Per-Sector Grades/Stages Toggle Editor -->
            <div v-if="showSectorGradesEditor && activeSectorGradesTable" class="border-b border-indigo-200 bg-white p-5">
              <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <div>
                  <h4 class="text-base font-extrabold text-slate-900">
                    🎯 دیاریکردنی قۆناغ و بەشەکان بۆ هەر کەرتێک (ڕێکخراوە بەپێی هۆڵەکان / Rooms)
                  </h4>
                  <p class="mt-0.5 text-sm text-slate-600">
                    قۆناغەکانی هەر کەرتێک خۆکارانە لە دابەشکردنی هۆڵەکانەوە (Rooms) دێن، و هەر کاتێک بتەوێت دەتوانیت بە یەک کلیک قۆناغێک زیاد بکەیت یان بیبڕیت.
                  </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                  <button
                    v-if="hasUnsavedChanges"
                    type="button"
                    :disabled="isSaving"
                    @click="revertChanges"
                    class="rounded-lg border border-amber-300 bg-amber-50 px-3.5 py-1.5 text-sm font-bold text-amber-800 transition hover:bg-amber-100 disabled:opacity-50"
                  >
                    ↩️ گەڕاندنەوە
                  </button>
                  <button
                    type="button"
                    :disabled="isSaving || !canSaveSchedule"
                    :title="!canSaveSchedule ? 'هیچ گۆڕانکارییەک نییە' : ''"
                    @click="saveSchedule"
                    class="rounded-lg bg-emerald-600 px-3.5 py-1.5 text-sm font-bold text-white transition hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50"
                  >
                    {{ isSaving ? 'پاشەکەوت دەکرێت...' : '💾 پاشەکەوتکردن' }}
                  </button>
                  <button
                    type="button"
                    @click="resetSlotSectorGrades(activeSectorGradesTable.slot_id)"
                    class="rounded-lg border border-teal-300 bg-teal-50 px-3 py-1.5 text-sm font-bold text-teal-800 transition hover:bg-teal-100"
                  >
                    🔄 هاوتاکردن لەگەڵ هۆڵەکان (Rooms)
                  </button>
                </div>
              </div>

              <!-- Time Slot Tabs inside Sector-Grades Editor -->
              <div v-if="proctoringData.tables.length > 1" class="mb-4 flex flex-wrap gap-2">
                <button
                  v-for="tbl in proctoringData.tables"
                  :key="'sgtab-' + tbl.slot_id"
                  type="button"
                  @click="activeSectorGradesSlotId = tbl.slot_id"
                  :class="[
                    'rounded-xl border-2 px-4 py-2 text-sm font-extrabold transition',
                    activeSectorGradesTable.slot_id === tbl.slot_id
                      ? 'border-indigo-600 bg-indigo-50 text-indigo-900'
                      : 'border-slate-200 bg-white text-slate-600 hover:border-indigo-300',
                  ]"
                >
                  🕒 کاتژمێر ( {{ tbl.time }} )
                </button>
              </div>

              <!-- Sectors Grid -->
              <div class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="sector in activeSectorGradesTable.sectors"
                  :key="'sg-' + activeSectorGradesTable.slot_id + '-' + sector.number"
                  class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/80 px-3.5 py-2.5"
                >
                  <span class="min-w-[85px] text-base font-extrabold text-indigo-900">
                    {{
                      proctoringSectorNames[sector.number]?.trim() ||
                      props.roomSummary?.sector_names?.[String(sector.number)] ||
                      `کەرتی ${sector.label}`
                    }}
                  </span>
                  <div class="flex flex-wrap items-center gap-1.5">
                    <button
                      v-for="g in getBookletSlotGrades(activeSectorGradesTable.slot_id)"
                      :key="'sgb-' + sector.number + '-' + g.grade_id"
                      type="button"
                      :title="
                        getRoomStudentCountForSectorGrade(sector.number, g.grade_id) !== null
                          ? `${g.full_label} — لە هۆڵەکاندا: ${toKurdishDigits(getRoomStudentCountForSectorGrade(sector.number, g.grade_id))} خوێندکار`
                          : g.full_label
                      "
                      @click="toggleGradeInSector(activeSectorGradesTable.slot_id, sector.number, g.grade_id)"
                      :class="[
                        'rounded-lg border px-2.5 py-1 text-sm font-bold transition',
                        isGradeExcludedFromSector(activeSectorGradesTable.slot_id, sector.number, g.grade_id)
                          ? 'border-red-300 bg-red-50 text-red-500 line-through opacity-75'
                          : 'border-emerald-400 bg-emerald-50 text-emerald-900 hover:border-emerald-600',
                      ]"
                    >
                      <span>{{ isGradeExcludedFromSector(activeSectorGradesTable.slot_id, sector.number, g.grade_id) ? '✕' : '✓' }}</span>
                      <span class="mr-1">{{ g.short_label }}</span>
                      <span
                        v-if="(getRoomStudentCountForSectorGrade(sector.number, g.grade_id) || 0) > 0"
                        class="mr-1 rounded bg-emerald-200/70 px-1 text-xs font-extrabold text-emerald-950"
                      >
                        {{ toKurdishDigits(getRoomStudentCountForSectorGrade(sector.number, g.grade_id)) }}
                      </span>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Optional Custom Sector Names Editor -->
            <div v-if="showSectorNamesEditor && activeProctoringTable" class="border-b border-indigo-200 bg-white p-5">
              <p class="mb-3 text-base font-semibold text-slate-600">
                دەتوانیت ناوی تایبەت بۆ هەر کەرتێک بنووسیت (بۆ نموونە: <span class="font-bold text-slate-900">کەرتی ICT</span>، <span class="font-bold text-slate-900">Lab 4</span>). ئەگەر بەتاڵ بێت بە شێوەی خۆکار <span class="font-bold text-slate-900">کەرتی ١، ٢...</span> دەنووسرێت:
              </p>
              <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-5">
                <div
                  v-for="sector in activeProctoringTable.sectors"
                  :key="'sn-' + sector.number"
                  class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2"
                >
                  <span class="shrink-0 text-base font-extrabold text-indigo-800">{{ sector.label }}:</span>
                  <input
                    v-model="proctoringSectorNames[sector.number]"
                    type="text"
                    :placeholder="`کەرتی ${sector.label}`"
                    class="w-full bg-transparent text-base font-bold text-slate-800 placeholder-slate-400 focus:outline-none"
                  />
                </div>
              </div>
            </div>

            <!-- Print & Word Actions -->
            <div class="space-y-3 p-5">
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-indigo-200 bg-white p-4">
                <div>
                  <div class="text-base font-extrabold text-slate-900">
                    هەموو کاتەکان بەیەکەوە ({{ toKurdishDigits(proctoringData.tables.length) }} کات)
                  </div>
                  <div class="mt-0.5 text-sm text-slate-600">
                    هەموو ڕۆژەکانی هەموو کاتەکان لە یەک فایلی پرێنت یان وۆرددا (هەر ڕۆژێک پەڕەیەکی جیا)
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="openBookletLogPrint(null)"
                    class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-indigo-800 disabled:opacity-50 md:text-base"
                  >
                    🖨️ پرێنتکردنی هەموو کاتەکان
                  </button>
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="downloadBookletLogWord(null)"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-50 md:text-base"
                  >
                    📄 داگرتن بە وۆرد (هەموو کاتەکان)
                  </button>
                </div>
              </div>

              <!-- Individual Time Slot Buttons (when 2+ slots exist) -->
              <div v-if="proctoringData.tables.length > 1" class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="tbl in proctoringData.tables"
                  :key="'bl-' + tbl.slot_id"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div>
                    <div class="text-base font-extrabold text-slate-900">🕒 کاتژمێر ( {{ tbl.time }} )</div>
                    <div class="mt-0.5 text-sm text-slate-600">
                      {{ toKurdishDigits(tbl.days?.length || 0) }} پەڕە (ڕۆژ)
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="openBookletLogPrint(tbl.slot_id)"
                      class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-900 disabled:opacity-50"
                    >
                      🖨️ پرێنت
                    </button>
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="downloadBookletLogWord(tbl.slot_id)"
                      class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-blue-700 disabled:opacity-50"
                    >
                      📄 وۆرد
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- Empty State if Proctoring Not Yet Generated -->
          <div v-else class="flex flex-wrap items-center justify-between gap-4 bg-white p-5">
            <p class="text-base font-semibold text-slate-600">
              بۆ دروستکردنی تۆماری دەفتەر لە م.چاودێر، سەرەتا پێویستە خشتەی چاودێری مامۆستایان دروست بکەیت.
            </p>
            <button
              type="button"
              @click="activeOutputTab = 'proctoring'"
              class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-teal-800 md:text-base"
            >
              🛡️ چوون بۆ خشتەی چاودێری
            </button>
          </div>
        </div>

        <!-- 2. Sector Absences Log (غیاباتی ناو کەرتەکان) -->
        <div class="overflow-hidden rounded-2xl border-2 border-emerald-200 bg-emerald-50/40 shadow-md">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-emerald-200 bg-gradient-to-l from-emerald-900 via-teal-900 to-slate-900 px-5 py-4 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">📝</span>
              <div>
                <h2 class="text-lg font-extrabold md:text-xl">تۆماری غیاباتی ناو کەرتەکان</h2>
                <p class="mt-0.5 text-sm text-emerald-100 md:text-base">
                  بۆ هەر کەرتێک پەڕەیەکی سەربەخۆی A4 درێژی کە هەموو ڕۆژەکانی تاقیکردنەوە، بابەت، قۆناغ، خوێندکاری نەهاتوو، م.چاودێر و واژۆی تێدایە
                </p>
              </div>
            </div>
            <div v-if="proctoringData && proctoringData.tables?.length" class="flex flex-wrap items-center gap-2">
              <span class="rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-sm font-bold text-emerald-100">
                ناوی کەرت و قۆناغی کەرتەکان لە ڕێکخستنی سەرەوە دەخوێنرێتەوە ✓
              </span>
            </div>
          </div>

          <template v-if="proctoringData && proctoringData.tables?.length">
            <div class="space-y-3 p-5">
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-white p-4">
                <div>
                  <div class="text-base font-extrabold text-slate-900">
                    هەموو کاتەکان بەیەکەوە ({{ toKurdishDigits(proctoringData.tables.length) }} کات — {{ toKurdishDigits(proctoringData.tables.reduce((acc, t) => acc + (t.sectors?.length || 0), 0)) }} پەڕە)
                  </div>
                  <div class="mt-0.5 text-sm text-slate-600">
                    هەموو کەرتەکانی هەموو کاتەکان لە یەک فایلی پرێنت یان وۆرددا (هەر کەرتێک پەڕەیەکی جیا)
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="openSectorAbsenceLogPrint(null)"
                    class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-emerald-800 disabled:opacity-50 md:text-base"
                  >
                    🖨️ پرێنتکردنی هەموو کاتەکان
                  </button>
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="downloadSectorAbsenceLogWord(null)"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-50 md:text-base"
                  >
                    📄 داگرتن بە وۆرد (هەموو کاتەکان)
                  </button>
                </div>
              </div>

              <!-- Individual Time Slot Buttons (when 2+ slots exist) -->
              <div v-if="proctoringData.tables.length > 1" class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="tbl in proctoringData.tables"
                  :key="'sal-' + tbl.slot_id"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div>
                    <div class="text-base font-extrabold text-slate-900">🕒 کاتژمێر ( {{ tbl.time }} )</div>
                    <div class="mt-0.5 text-sm text-slate-600">
                      {{ toKurdishDigits(tbl.sectors?.length || 0) }} پەڕە (کەرت)
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="openSectorAbsenceLogPrint(tbl.slot_id)"
                      class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-900 disabled:opacity-50"
                    >
                      🖨️ پرێنت
                    </button>
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="downloadSectorAbsenceLogWord(tbl.slot_id)"
                      class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-blue-700 disabled:opacity-50"
                    >
                      📄 وۆرد
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- Empty State if Proctoring Not Yet Generated -->
          <div v-else class="flex flex-wrap items-center justify-between gap-4 bg-white p-5">
            <p class="text-base font-semibold text-slate-600">
              بۆ دروستکردنی تۆماری غیاباتی ناو کەرتەکان، سەرەتا پێویستە خشتەی چاودێری مامۆستایان دروست بکەیت.
            </p>
            <button
              type="button"
              @click="activeOutputTab = 'proctoring'"
              class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-teal-800 md:text-base"
            >
              🛡️ چوون بۆ خشتەی چاودێری
            </button>
          </div>
        </div>

        <!-- 4. Daily Student Absence Log (تۆماری نەهاتنی خوێندکاران) -->
        <div class="overflow-hidden rounded-2xl border-2 border-rose-200 bg-rose-50/40 shadow-md">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-rose-200 bg-gradient-to-l from-rose-900 via-red-900 to-slate-900 px-5 py-4 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">📌</span>
              <div>
                <h2 class="text-lg font-extrabold md:text-xl">تۆماری نەهاتنی خوێندکاران</h2>
                <p class="mt-0.5 text-sm text-rose-100 md:text-base">
                  بۆ هەر ڕۆژێکی تاقیکردنەوە پەڕەیەکی سەربەخۆی A4 درێژی بە کەرتەکان، تاقیکردنەوە، قۆناغ، م.چاودێر، خوێندکاری نەهاتوو و واژۆی وەرگر
                </p>
              </div>
            </div>
            <div v-if="proctoringData && proctoringData.tables?.length" class="flex flex-wrap items-center gap-2">
              <span class="rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-sm font-bold text-rose-100">
                ناوی کەرت و قۆناغی کەرتەکان لە ڕێکخستنی سەرەوە دەخوێنرێتەوە ✓
              </span>
            </div>
          </div>

          <template v-if="proctoringData && proctoringData.tables?.length">
            <div class="space-y-3 p-5">
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-white p-4">
                <div>
                  <div class="text-base font-extrabold text-slate-900">
                    هەموو کاتەکان بەیەکەوە ({{ toKurdishDigits(proctoringData.tables.length) }} کات — {{ toKurdishDigits(proctoringData.tables.reduce((acc, t) => acc + (t.days?.length || 0), 0)) }} پەڕە)
                  </div>
                  <div class="mt-0.5 text-sm text-slate-600">
                    هەموو ڕۆژەکانی هەموو کاتەکان لە یەک فایلی پرێنت یان وۆرددا (هەر ڕۆژێک پەڕەیەکی جیا)
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="openStudentAbsenceLogPrint(null)"
                    class="rounded-xl bg-rose-700 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-rose-800 disabled:opacity-50 md:text-base"
                  >
                    🖨️ پرێنتکردنی هەموو کاتەکان
                  </button>
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="downloadStudentAbsenceLogWord(null)"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-50 md:text-base"
                  >
                    📄 داگرتن بە وۆرد (هەموو کاتەکان)
                  </button>
                </div>
              </div>

              <!-- Individual Time Slot Buttons (when 2+ slots exist) -->
              <div v-if="proctoringData.tables.length > 1" class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="tbl in proctoringData.tables"
                  :key="'stal-' + tbl.slot_id"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div>
                    <div class="text-base font-extrabold text-slate-900">🕒 کاتژمێر ( {{ tbl.time }} )</div>
                    <div class="mt-0.5 text-sm text-slate-600">
                      {{ toKurdishDigits(tbl.days?.length || 0) }} پەڕە (ڕۆژ)
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="openStudentAbsenceLogPrint(tbl.slot_id)"
                      class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-900 disabled:opacity-50"
                    >
                      🖨️ پرێنت
                    </button>
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="downloadStudentAbsenceLogWord(tbl.slot_id)"
                      class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-blue-700 disabled:opacity-50"
                    >
                      📄 وۆرد
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- Empty State if Proctoring Not Yet Generated -->
          <div v-else class="flex flex-wrap items-center justify-between gap-4 bg-white p-5">
            <p class="text-base font-semibold text-slate-600">
              بۆ دروستکردنی تۆماری نەهاتنی خوێندکاران، سەرەتا پێویستە خشتەی چاودێری مامۆستایان دروست بکەیت.
            </p>
            <button
              type="button"
              @click="activeOutputTab = 'proctoring'"
              class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-teal-800 md:text-base"
            >
              🛡️ چوون بۆ خشتەی چاودێری
            </button>
          </div>
        </div>

        <!-- 5. Sector Covers (بەرگی کەرتەکان) -->
        <div class="overflow-hidden rounded-2xl border-2 border-purple-200 bg-purple-50/40 shadow-md">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-purple-200 bg-gradient-to-l from-purple-900 via-violet-900 to-slate-900 px-5 py-4 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">🏷️</span>
              <div>
                <h2 class="text-lg font-extrabold md:text-xl">بەرگی کەرتەکان</h2>
                <p class="mt-0.5 text-sm text-purple-100 md:text-base">
                  بۆ هەر کەرتێک پەڕەیەکی سەربەخۆی A4 درێژی بە ناوی کەرت، کاتژمێر، قۆناغەکان، ژمارەی ڕاستەقینەی خوێندکاران لە داتابەیسەوە و کۆی گشتی
                </p>
              </div>
            </div>
          </div>

          <template v-if="proctoringData && proctoringData.tables?.length">
            <!-- Print & Word Actions -->
            <div class="space-y-3 p-5">
              <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-purple-200 bg-white p-4">
                <div>
                  <div class="text-base font-extrabold text-slate-900">
                    هەموو کاتەکان بەیەکەوە ({{ toKurdishDigits(proctoringData.tables.length) }} کات — {{ toKurdishDigits(proctoringData.tables.reduce((acc, t) => acc + (t.sectors?.length || 0), 0)) }} پەڕە)
                  </div>
                  <div class="mt-0.5 text-sm text-slate-600">
                    بەرگی هەموو کەرتەکانی هەموو کاتەکان لە یەک فایلی پرێنت یان وۆرددا (هەر کەرتێک پەڕەیەکی A4)
                  </div>
                </div>
                <div class="flex flex-wrap items-center gap-2.5">
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="openSectorCoversPrint(null)"
                    class="rounded-xl bg-purple-700 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-purple-800 disabled:opacity-50 md:text-base"
                  >
                    🖨️ پرێنتکردنی هەموو کاتەکان
                  </button>
                  <button
                    type="button"
                    :disabled="isSaving"
                    @click="downloadSectorCoversWord(null)"
                    class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-50 md:text-base"
                  >
                    📄 داگرتن بە وۆرد (هەموو کاتەکان)
                  </button>
                </div>
              </div>

              <!-- Individual Time Slot Buttons (when 2+ slots exist) -->
              <div v-if="proctoringData.tables.length > 1" class="grid grid-cols-1 gap-3 md:grid-cols-2">
                <div
                  v-for="tbl in proctoringData.tables"
                  :key="'scov-' + tbl.slot_id"
                  class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4"
                >
                  <div>
                    <div class="text-base font-extrabold text-slate-900">🕒 کاتژمێر ( {{ tbl.time }} )</div>
                    <div class="mt-0.5 text-sm text-slate-600">
                      {{ toKurdishDigits(tbl.sectors?.length || 0) }} پەڕە (کەرت)
                    </div>
                  </div>
                  <div class="flex items-center gap-2">
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="openSectorCoversPrint(tbl.slot_id)"
                      class="rounded-xl bg-slate-800 px-4 py-2 text-sm font-bold text-white transition hover:bg-slate-900 disabled:opacity-50"
                    >
                      🖨️ پرێنت
                    </button>
                    <button
                      type="button"
                      :disabled="isSaving"
                      @click="downloadSectorCoversWord(tbl.slot_id)"
                      class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-bold text-white transition hover:bg-blue-700 disabled:opacity-50"
                    >
                      📄 وۆرد
                    </button>
                  </div>
                </div>
              </div>
            </div>
          </template>

          <!-- Empty State if Proctoring Not Yet Generated -->
          <div v-else class="flex flex-wrap items-center justify-between gap-4 bg-white p-5">
            <p class="text-base font-semibold text-slate-600">
              بۆ دروستکردنی بەرگی کەرتەکان، سەرەتا پێویستە خشتەی چاودێری مامۆستایان دروست بکەیت.
            </p>
            <button
              type="button"
              @click="activeOutputTab = 'proctoring'"
              class="rounded-xl bg-teal-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-teal-800 md:text-base"
            >
              🛡️ چوون بۆ خشتەی چاودێری
            </button>
          </div>
        </div>

        <!-- 5. Subject Teacher Booklet Handover Log (تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە) -->
        <div class="overflow-hidden rounded-2xl border-2 border-amber-200 bg-amber-50/40 shadow-md">
          <div class="flex flex-wrap items-center justify-between gap-4 bg-gradient-to-l from-amber-900 via-orange-900 to-slate-900 px-5 py-4 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">📚</span>
              <div>
                <h2 class="text-lg font-extrabold md:text-xl">تۆماری پێدان و وەرگرتنەوەی دەفتەر بەمامۆستای وانە</h2>
                <p class="mt-0.5 text-sm text-amber-100 md:text-base">
                  بەپێی خشتەی تاقیکردنەوەکان — هەر ڕۆژێکی تاقیکردنەوە لە پەڕەیەکی سەربەخۆی A4 بە قۆناغ، ناوی تاقیکردنەوە و ناوی مامۆستای بابەت
                </p>
              </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
              <span class="rounded-xl border border-white/20 bg-white/10 px-3.5 py-2 text-sm font-bold text-amber-100">
                {{ toKurdishDigits(scheduleData.rows?.length || 0) }} پەڕە (ڕۆژ)
              </span>
              <button
                type="button"
                :disabled="isSaving"
                @click="openTeacherBookletLogPrint"
                class="rounded-xl bg-amber-500 px-5 py-2.5 text-sm font-bold text-slate-950 shadow-xs transition hover:bg-amber-400 disabled:opacity-50 md:text-base"
              >
                🖨️ پرێنتکردن (A4)
              </button>
              <button
                type="button"
                :disabled="isSaving"
                @click="downloadTeacherBookletLogWord"
                class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-50 md:text-base"
              >
                📄 داگرتن بە وۆرد
              </button>
            </div>
          </div>
        </div>

        <!-- 6. Envelope Covers (بەرگی زەرفەکان) -->
        <div class="overflow-hidden rounded-2xl border-2 border-cyan-200 bg-cyan-50/40 shadow-md">
          <div class="flex flex-wrap items-center justify-between gap-3 border-b border-cyan-200 bg-gradient-to-l from-cyan-900 via-sky-900 to-slate-900 px-5 py-4 text-white">
            <div class="flex items-center gap-3">
              <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-xl">✉️</span>
              <div>
                <h2 class="text-lg font-extrabold md:text-xl">بەرگی زەرفەکان</h2>
                <p class="mt-0.5 text-sm text-cyan-100 md:text-base">
                  بەپێی خشتەی تاقیکردنەوەکان — بەرگی زەرفی بەروار، ڕۆژ، بابەت، قۆناغ، کات و ژمارەی خوێندکاران لەسەر A4 درێژی
                </p>
              </div>
            </div>
            <div v-if="scheduleData && scheduleData.rows?.length" class="flex flex-wrap items-center gap-2.5">
              <button
                type="button"
                :disabled="isSaving"
                @click="openEnvelopeCoversPrint"
                class="rounded-xl bg-cyan-500 px-5 py-2.5 text-sm font-bold text-slate-950 shadow-xs transition hover:bg-cyan-400 disabled:opacity-50 md:text-base"
              >
                🖨️ پرێنتکردن (A4)
              </button>
              <button
                type="button"
                :disabled="isSaving"
                @click="downloadEnvelopeCoversWord"
                class="rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-bold text-white shadow-xs transition hover:bg-blue-700 disabled:opacity-50 md:text-base"
              >
                📄 داگرتن بە وۆرد
              </button>
            </div>
          </div>
        </div>
        </template>
      </div>
    </div>

    <!-- Confirm Delete Modal -->
    <Transition
      enter-active-class="transition duration-200 ease-out"
      enter-from-class="opacity-0"
      enter-to-class="opacity-100"
      leave-active-class="transition duration-150 ease-in"
      leave-from-class="opacity-100"
      leave-to-class="opacity-0"
    >
      <div
        v-if="showDeleteModal && scheduleToDelete"
        class="exam-schedule-page fixed inset-0 z-50 flex items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs"
        dir="rtl"
        @click.self="closeDeleteModal"
      >
        <div
          class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl transition-all"
        >
          <!-- Top Accent Bar -->
          <div class="h-1.5 w-full bg-gradient-to-l from-red-500 via-rose-500 to-red-600"></div>

          <div class="p-6">
            <div class="flex items-start gap-4">
              <div
                class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-red-50 text-2xl ring-8 ring-red-50/60"
              >
                🗑️
              </div>
              <div class="flex-1">
                <h3 class="text-lg font-extrabold text-slate-900">دڵنیایت لە سڕینەوەی خشتەکە؟</h3>
                <p class="mt-1 text-sm leading-relaxed text-slate-500">
                  ئەم کردارە ناگەڕێتەوە و هەموو زانیارییەکانی ئەم خشتە پاشەکەوتکراوە بە تەواوی دەسڕێنەوە.
                </p>
              </div>
            </div>

            <!-- Schedule Summary Card -->
            <div class="mt-4 rounded-xl border border-red-100 bg-red-50/50 px-4 py-3">
              <div class="text-sm font-bold text-slate-800">{{ scheduleToDelete.title }}</div>
              <div class="mt-1 flex items-center gap-2 text-sm text-slate-500">
                <span>📅 {{ scheduleToDelete.start_date }} تا {{ scheduleToDelete.end_date }}</span>
              </div>
            </div>

            <!-- Actions -->
            <div class="mt-6 flex items-center justify-end gap-2.5">
              <button
                type="button"
                :disabled="isDeleting"
                @click="closeDeleteModal"
                class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50"
              >
                پاشگەزبوونەوە
              </button>
              <button
                type="button"
                :disabled="isDeleting"
                @click="confirmDeleteSchedule"
                class="flex items-center gap-2 rounded-xl bg-gradient-to-l from-red-600 to-rose-600 px-5 py-2.5 text-sm font-bold text-white shadow-md shadow-red-200 transition hover:from-red-700 hover:to-rose-700 disabled:opacity-60"
              >
                <span v-if="isDeleting">⏳ لە سڕینەوەدایە...</span>
                <span v-else>🗑️ بەڵێ، بیسڕەوە</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </Transition>
  </Layout>
</template>

<style>
.exam-schedule-page {
  --text-xs: 0.875rem;
  --text-xs--line-height: 1.45;
  --text-sm: 0.975rem;
  --text-sm--line-height: 1.5;
  --text-base: 1.075rem;
  --text-base--line-height: 1.5;
  --text-lg: 1.2rem;
  --text-lg--line-height: 1.45;
  --text-xl: 1.35rem;
  --text-xl--line-height: 1.4;
  --text-2xl: 1.6rem;
  --text-2xl--line-height: 1.35;
  font-size: 0.975rem;
}

.exam-schedule-page input[type='text'],
.exam-schedule-page input[type='date'],
.exam-schedule-page input[type='number'],
.exam-schedule-page select,
.exam-schedule-page textarea {
  font-size: 1rem;
  line-height: 1.5;
}

.exam-schedule-page input[type='checkbox'] {
  width: 1.1rem;
  height: 1.1rem;
}
</style>
