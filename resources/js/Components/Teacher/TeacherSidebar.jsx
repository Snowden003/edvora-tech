import React, { useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import {
    Home,
    LayoutDashboard,
    BookOpen,
    UserCheck,
    HelpCircle,
    Bell,
    UserCog,
    LogOut,
    ChevronRight,
    ChevronLeft,
    ChevronDown,
    X,
    ShieldCheck,
    Sparkles,
    GraduationCap,
    Users,
    MessageSquare,
    Video,
    Gift,
    Star,
    FolderOpen,
    NotebookPen,
    ClipboardList,
    CalendarCheck,
    ClipboardCheck,
    BookMarked
} from 'lucide-react';

// Tools available inside each course (mirrors the course-detail tab bar).
const COURSE_TOOLS = [
    { key: 'detail',     label: 'جزئیات دوره',        Icon: BookMarked,     tab: null },
    { key: 'syllabus',   label: 'سرفصل‌ها',           Icon: ClipboardList,  tab: 'syllabus' },
    { key: 'students',   label: 'دانشجویان',          Icon: Users,          tab: 'students' },
    { key: 'points',     label: 'سیستم امتیاز',       Icon: Gift,           tab: 'points' },
    { key: 'reviews',    label: 'نظرات',              Icon: Star,           tab: 'reviews' },
    { key: 'documents',  label: 'اسناد و جزوات',      Icon: FolderOpen,     tab: 'documents' },
    { key: 'history',    label: 'تاریخچه جلسات',      Icon: CalendarCheck,  tab: 'history' },
    { key: 'attendance', label: 'حضور و غیاب',        Icon: ClipboardCheck, tab: 'attendance' },
    { key: 'classnotes', label: 'یادداشت‌های کلاسی',  Icon: NotebookPen,    tab: 'classnotes' },
    { key: 'chat',       label: 'چت صنف',             Icon: MessageSquare,  tab: 'chat' },
    { key: 'curriculum', label: 'مدیریت دروس',        Icon: Video,          tab: 'curriculum' },
];

export default function TeacherSidebar({
    isOpen,
    setIsOpen,
    isCollapsed,
    setIsCollapsed
}) {
    const page = usePage();
    const url = page?.url || (typeof window !== 'undefined' ? window.location.pathname : '') || '';
    const props = page?.props || {};
    const auth = props.auth || {};
    const teacherNav = props.teacherNav || {};
    const unreadNotificationsCount = props.unreadNotificationsCount || 0;

    // Which course's tool list is manually expanded
    const [expandedCourseId, setExpandedCourseId] = useState(null);
    const [coursesOpen, setCoursesOpen] = useState(true);

    // Save collapse state in localStorage
    const toggleCollapse = () => {
        const next = !isCollapsed;
        setIsCollapsed(next);
        try {
            localStorage.setItem('teacherSidebarCollapsed', String(next));
        } catch (e) {
            // ignore
        }
    };

    const path = url.split('?')[0];
    const currentCourseId = (() => {
        const m = path.match(/^\/teacher\/courses\/(\d+)/) || path.match(/^\/courses\/(\d+)/);
        return m ? m[1] : null;
    })();
    const activeTab = (() => {
        const q = url.includes('?') ? url.split('?')[1] : '';
        return new URLSearchParams(q).get('tab') || null;
    })();

    const isDashboardActive = path === '/teacher/dashboard' || path === '/teacher';
    const isAiChatActive = path.startsWith('/ai-chat') || path.startsWith('/assistant');
    const isCoursesHubActive = path === '/teacher/your-courses' || path === '/teacher/courses';
    const isCourseContext = Boolean(currentCourseId);
    const isEnrollmentsActive = path.startsWith('/teacher/enrollment-requests');
    const isStudentsActive = path.startsWith('/teacher/students');
    const isQuizzesActive = path.startsWith('/teacher/quizzes');
    const isNotificationsActive = path.startsWith('/teacher/notifications');
    const isProfileActive = path.startsWith('/profile');
    const isChatActive = /^\/courses\/\d+\/chat/.test(path);

    const rawCourses = teacherNav?.courses || [];
    const teacherCourses = Array.isArray(rawCourses) ? rawCourses : Object.values(rawCourses || {});
    const totalTeacherCourses = teacherNav?.totalCourses ?? teacherCourses.length;
    const pendingEnrollments = teacherNav?.pendingEnrollmentsCount || 0;
    const unreadNotifications = Number(unreadNotificationsCount) || 0;

    const user = auth?.user || {};
    const userAvatar = user?.avatar_url || (typeof user?.avatar === 'string' && user.avatar
        ? (user.avatar.startsWith('http') ? user.avatar : `/storage/${user.avatar}`)
        : null);

    const toggleCourse = (id) => {
        setExpandedCourseId(prev => (String(prev) === String(id) ? null : id));
    };

    const navItemClasses = (active) => `
        w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors group
        ${active
            ? 'bg-[#0A58CA] dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 text-white shadow-md shadow-[#0A58CA]/20 dark:shadow-[0_0_20px_rgba(0,240,255,0.3)]'
            : 'text-slate-600 dark:text-slate-300 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-[#F5F8FC] dark:hover:bg-cyan-500/10'}
    `;

    const iconWrapClasses = (active) => `
        w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors
        ${active
            ? 'bg-white/20 text-white'
            : 'bg-slate-100 dark:bg-[#0c1a36] text-slate-600 dark:text-slate-300 group-hover:bg-[#0A58CA]/10 dark:group-hover:bg-cyan-500/20 group-hover:text-[#0A58CA] dark:group-hover:text-cyan-400'}
    `;

    const sectionLabel = (text) => !isCollapsed && (
        <div className="px-3 pb-2 text-[11px] font-bold tracking-wider text-slate-400 dark:text-cyan-300/80">
            {text}
        </div>
    );

    return (
        <>
            {/* Mobile Backdrop Overlay */}
            {isOpen && (
                <div
                    onClick={() => setIsOpen(false)}
                    className="fixed inset-0 z-40 bg-slate-950/75 lg:hidden"
                    aria-hidden="true"
                />
            )}

            {/* Sidebar Shell - Positioned on the RIGHT */}
            <aside
                className={`fixed top-0 bottom-0 right-0 z-50 flex flex-col bg-white dark:bg-[#071328] border-l border-[#E5EAF2] dark:border-cyan-500/20 shadow-2xl lg:shadow-none transition-transform duration-300 ease-in-out select-none
                    ${isOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'}
                    ${isCollapsed ? 'lg:w-20' : 'lg:w-72'}
                    w-72 max-w-[85vw]
                `}
                dir="rtl"
            >
                {/* Desktop Collapse Button */}
                <button
                    onClick={toggleCollapse}
                    type="button"
                    title={isCollapsed ? 'گسترش منو' : 'جمع کردن منو'}
                    className="hidden lg:flex absolute -left-3.5 top-6 z-30 w-7 h-7 bg-white dark:bg-[#091224] border border-[#E5EAF2] dark:border-cyan-500/40 rounded-full items-center justify-center text-slate-500 dark:text-cyan-400 hover:text-[#0A58CA] dark:hover:text-cyan-300 shadow-md dark:shadow-[0_0_15px_rgba(0,240,255,0.3)] transition-transform duration-200 hover:scale-110 active:scale-95"
                >
                    {isCollapsed ? (
                        <ChevronLeft size={15} />
                    ) : (
                        <ChevronRight size={15} />
                    )}
                </button>

                {/* Mobile Drawer Header */}
                <div className="flex lg:hidden items-center justify-between p-4 border-b border-[#E5EAF2] dark:border-white/10 bg-slate-50/70 dark:bg-[#030917]/80">
                    <div className="flex items-center gap-2">
                        <div className="w-8 h-8 rounded-xl bg-[#0A58CA]/10 dark:bg-cyan-500/20 text-[#0A58CA] dark:text-cyan-400 dark:border dark:border-cyan-500/30 flex items-center justify-center font-black text-sm">
                            E
                        </div>
                        <div>
                            <span className="text-xs font-black text-[#111827] dark:text-white block">ادورا تک</span>
                            <span className="text-[10px] text-[#0A58CA] dark:text-cyan-400 font-bold">پنل مدرسین</span>
                        </div>
                    </div>
                    <button
                        onClick={() => setIsOpen(false)}
                        className="p-2 rounded-xl bg-slate-100 dark:bg-[#0c1a36] text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white transition-colors"
                        aria-label="بستن منو"
                    >
                        <X size={18} />
                    </button>
                </div>

                {/* Desktop Brand Header */}
                <div className="hidden lg:flex p-4 lg:p-5 border-b border-[#E5EAF2] dark:border-white/10 items-center gap-3">
                    <a href="/" className="flex items-center gap-3 group overflow-hidden">
                        <div className="relative w-10 h-10 rounded-xl overflow-hidden shrink-0 shadow-md shadow-[#0A58CA]/10 dark:shadow-cyan-500/10 border border-[#E5EAF2] dark:border-cyan-500/30 group-hover:scale-105 transition-transform duration-300">
                            <img
                                src="/assets/images/logo1.jpg"
                                alt="Edvora Tech"
                                width="40"
                                height="40"
                                loading="eager"
                                decoding="async"
                                className="w-full h-full object-cover"
                                onError={(e) => {
                                    e.target.style.display = 'none';
                                    if (e.target.nextElementSibling) {
                                        e.target.nextElementSibling.style.display = 'flex';
                                    }
                                }}
                            />
                            <div className="hidden w-full h-full bg-gradient-to-tr from-[#0A58CA] to-[#1683F7] items-center justify-center text-white font-bold text-base">
                                E
                            </div>
                        </div>

                        {!isCollapsed && (
                            <div className="flex flex-col min-w-0 transition-opacity duration-200">
                                <span className="font-extrabold text-[#111827] dark:text-white text-base leading-tight tracking-tight group-hover:text-[#0A58CA] dark:group-hover:text-cyan-400 transition-colors truncate">
                                    ادورا تک
                                </span>
                                <div className="flex items-center gap-1 mt-0.5">
                                    <ShieldCheck size={12} className="text-[#0A58CA] dark:text-cyan-400 shrink-0" />
                                    <span className="text-[11px] font-bold text-[#0A58CA] dark:text-cyan-400 tracking-wider truncate">
                                        مدرس دوره
                                    </span>
                                </div>
                            </div>
                        )}
                    </a>
                </div>

                {/* Navigation Items (Scrollable) */}
                <div className="flex-1 overflow-y-auto overflow-x-hidden p-3 space-y-5">


                    {/* SECTION: MAIN MENU */}
                    <div>
                        {sectionLabel('منوی اصلی')}
                        <ul className="space-y-1">
                            {/* Home */}
                            <li>
                                <a
                                    href="/"
                                    title={isCollapsed ? 'صفحه اصلی سایت' : undefined}
                                    className="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-[#F5F8FC] dark:hover:bg-cyan-500/10 transition-colors group"
                                >
                                    <div className="w-8 h-8 rounded-lg bg-slate-100 dark:bg-[#0c1a36] flex items-center justify-center text-slate-600 dark:text-slate-300 group-hover:bg-[#0A58CA]/10 dark:group-hover:bg-cyan-500/20 group-hover:text-[#0A58CA] dark:group-hover:text-cyan-400 transition-colors shrink-0">
                                        <Home size={18} />
                                    </div>
                                    {!isCollapsed && <span>صفحه اصلی سایت</span>}
                                </a>
                            </li>

                            {/* Dashboard */}
                            <li>
                                <Link
                                    href="/teacher/dashboard"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'داشبورد' : undefined}
                                    className={navItemClasses(isDashboardActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isDashboardActive)}>
                                            <LayoutDashboard size={18} />
                                        </div>
                                        {!isCollapsed && <span>داشبورد اساتید</span>}
                                    </div>
                                </Link>
                            </li>

                            {/* Dedicated AI Assistant Page */}
                            <li>
                                <a
                                    href="/ai-chat"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'دستیار هوش مصنوعی' : undefined}
                                    className={`flex items-center justify-between px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors group ${
                                        isAiChatActive
                                            ? 'bg-gradient-to-r from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/20'
                                            : 'text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 hover:bg-indigo-50/70 dark:hover:bg-indigo-950/30'
                                    }`}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div
                                            className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors ${
                                                isAiChatActive
                                                    ? 'bg-white/20 text-white'
                                                    : 'bg-indigo-50 dark:bg-indigo-950/50 text-indigo-600 dark:text-indigo-400 group-hover:bg-indigo-100 dark:group-hover:bg-indigo-900/60'
                                            }`}
                                        >
                                            <Sparkles size={18} />
                                        </div>
                                        {!isCollapsed && <span>دستیار هوش مصنوعی</span>}
                                    </div>
                                    {!isCollapsed && (
                                        <span className="px-1.5 py-0.5 rounded text-[10px] font-black bg-indigo-100 dark:bg-indigo-900/60 text-indigo-700 dark:text-indigo-300 tracking-wider">
                                            AI
                                        </span>
                                    )}
                                </a>
                            </li>
                        </ul>
                    </div>

                    {/* SECTION: TEACHING */}
                    <div>
                        {sectionLabel('آموزش و تدریس')}
                        <ul className="space-y-1">
                            {/* My Courses – Accordion with per-course tools */}
                            <li>
                                <button
                                    type="button"
                                    onClick={() => {
                                        if (isCollapsed) toggleCollapse();
                                        setCoursesOpen(v => !v);
                                    }}
                                    title={isCollapsed ? 'دوره‌های من' : undefined}
                                    className={`w-full flex items-center justify-between gap-2 px-3 py-2.5 rounded-xl text-sm font-semibold transition-colors group ${
                                        isCoursesHubActive || isCourseContext
                                            ? 'bg-[#0A58CA] dark:bg-gradient-to-r dark:from-cyan-500 dark:to-blue-600 text-white shadow-md shadow-[#0A58CA]/20 dark:shadow-[0_0_20px_rgba(0,240,255,0.3)]'
                                            : 'text-slate-600 dark:text-slate-300 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-[#F5F8FC] dark:hover:bg-cyan-500/10'
                                    }`}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div
                                            className={`w-8 h-8 rounded-lg flex items-center justify-center shrink-0 transition-colors ${
                                                isCoursesHubActive || isCourseContext
                                                    ? 'bg-white/20 text-white'
                                                    : 'bg-slate-100 dark:bg-[#0c1a36] text-slate-600 dark:text-slate-300 group-hover:bg-[#0A58CA]/10 dark:group-hover:bg-cyan-500/20 group-hover:text-[#0A58CA] dark:group-hover:text-cyan-400'
                                            }`}
                                        >
                                            <BookOpen size={18} />
                                        </div>
                                        {!isCollapsed && <span className="truncate">دوره‌های من</span>}
                                    </div>
                                    <div className="flex items-center gap-1.5">
                                        {!isCollapsed && totalTeacherCourses > 0 && (
                                            <span className={`px-1.5 py-0.5 rounded-full text-[10px] font-bold ${
                                                isCoursesHubActive || isCourseContext
                                                    ? 'bg-white/25 text-white'
                                                    : 'bg-[#0A58CA]/10 dark:bg-cyan-500/20 text-[#0A58CA] dark:text-cyan-400 dark:border dark:border-cyan-500/30'
                                            }`}>
                                                {totalTeacherCourses}
                                            </span>
                                        )}
                                        {!isCollapsed && (
                                            <ChevronDown size={16} className={`transition-transform duration-200 ${coursesOpen ? 'rotate-180' : ''}`} />
                                        )}
                                    </div>
                                </button>

                                {!isCollapsed && coursesOpen && (
                                    <div className="mt-1 space-y-1 pr-4">
                                        {/* Link to All Courses Hub */}
                                        <Link
                                            href="/teacher/your-courses"
                                            onClick={() => setIsOpen(false)}
                                            className={`flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-xs font-bold transition-colors ${
                                                isCoursesHubActive
                                                    ? 'bg-[#0A58CA]/10 dark:bg-cyan-500/15 text-[#0A58CA] dark:text-cyan-400'
                                                    : 'text-slate-500 dark:text-slate-400 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-[#F5F8FC] dark:hover:bg-cyan-500/10'
                                            }`}
                                        >
                                            <span className="flex items-center gap-2 min-w-0">
                                                <GraduationCap size={15} className="shrink-0" />
                                                <span className="truncate">تمام دوره‌ها</span>
                                            </span>
                                            {totalTeacherCourses > 0 && (
                                                <span className="px-1.5 py-0.5 rounded-full text-[9px] font-bold bg-[#0A58CA]/10 dark:bg-cyan-500/20 text-[#0A58CA] dark:text-cyan-400">
                                                    {totalTeacherCourses}
                                                </span>
                                            )}
                                        </Link>


                                        {teacherCourses.length > 0 ? (
                                            teacherCourses.map((course) => {
                                                const isThisCourse = currentCourseId === String(course.id);
                                                const isOpen = String(expandedCourseId) === String(course.id) || isThisCourse;
                                                return (
                                                    <div key={course.id} className="rounded-xl overflow-hidden">
                                                        {/* Course Row */}
                                                        <div className={`flex items-center justify-between gap-1 pl-1 pr-2 py-1.5 rounded-xl transition-colors ${
                                                            isThisCourse ? 'bg-[#0A58CA]/10 dark:bg-cyan-500/15' : 'hover:bg-slate-50 dark:hover:bg-white/5'
                                                        }`}>
                                                            <Link
                                                                href={`/teacher/courses/${course.id}`}
                                                                onClick={() => setIsOpen(false)}
                                                                title={course.title}
                                                                className={`flex items-center gap-2 min-w-0 flex-1 text-xs font-bold transition-colors ${
                                                                    isThisCourse
                                                                        ? 'text-[#0A58CA] dark:text-cyan-400'
                                                                        : 'text-slate-600 dark:text-slate-300 hover:text-[#0A58CA] dark:hover:text-cyan-400'
                                                                }`}
                                                            >
                                                                <BookMarked size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                                                <span className="truncate">{course.title}</span>
                                                            </Link>
                                                            <button
                                                                type="button"
                                                                onClick={(e) => { e.preventDefault(); toggleCourse(course.id); }}
                                                                className="p-1 rounded-lg text-slate-400 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-slate-100 dark:hover:bg-white/10 transition-colors shrink-0"
                                                                title="ابزارهای دوره"
                                                                aria-label={`ابزارهای دوره ${course.title}`}
                                                            >
                                                                <ChevronDown size={14} className={`transition-transform duration-200 ${isOpen ? 'rotate-180' : ''}`} />
                                                            </button>
                                                        </div>

                                                        {/* Course Tools (expanded) */}
                                                        {isOpen && (
                                                            <div className="mt-1 mb-1 pr-4 space-y-0.5">
                                                                {COURSE_TOOLS.map(({ key, label, Icon, tab }) => {
                                                                    const href = tab
                                                                        ? `/teacher/courses/${course.id}?tab=${tab}`
                                                                        : `/teacher/courses/${course.id}`;
                                                                    const isToolActive = isThisCourse && ((tab && tab === activeTab) || (!tab && !activeTab));
                                                                    return (
                                                                        <Link
                                                                            key={key}
                                                                            href={href}
                                                                            onClick={() => setIsOpen(false)}
                                                                            className={`flex items-center gap-2 px-3 py-1.5 rounded-lg text-[11px] font-semibold transition-colors ${
                                                                                isToolActive
                                                                                    ? 'bg-[#0A58CA]/10 dark:bg-cyan-500/20 text-[#0A58CA] dark:text-cyan-400'
                                                                                    : 'text-slate-500 dark:text-slate-400 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-[#F5F8FC] dark:hover:bg-cyan-500/10'
                                                                            }`}
                                                                        >
                                                                            <Icon size={13} className="shrink-0" />
                                                                            <span className="truncate">{label}</span>
                                                                        </Link>
                                                                    );
                                                                })}
                                                            </div>
                                                        )}
                                                    </div>
                                                );
                                            })
                                        ) : (
                                            <div className="px-3 py-3 text-[11px] text-slate-400 dark:text-slate-500 rounded-xl bg-slate-50 dark:bg-white/5">
                                                هنوز دوره‌ای ثبت نشده است
                                            </div>
                                        )}

                                        {totalTeacherCourses > teacherCourses.length && (
                                            <Link
                                                href="/teacher/your-courses"
                                                onClick={() => setIsOpen(false)}
                                                className="flex items-center justify-between gap-2 px-3 py-2 rounded-xl text-[11px] font-bold text-[#0A58CA] dark:text-cyan-400 hover:bg-[#0A58CA]/5 dark:hover:bg-cyan-500/10 transition-colors"
                                            >
                                                <span>مشاهده همه دوره‌ها</span>
                                                <span className="text-[10px]">{totalTeacherCourses} دوره</span>
                                            </Link>
                                        )}
                                    </div>
                                )}
                            </li>

                            {/* Enrollment Requests */}
                            <li>
                                <Link
                                    href="/teacher/enrollment-requests"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'درخواست‌های ثبت‌نام' : undefined}
                                    className={navItemClasses(isEnrollmentsActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isEnrollmentsActive)}>
                                            <UserCheck size={18} />
                                        </div>
                                        {!isCollapsed && <span className="truncate">درخواست‌های ثبت‌نام</span>}
                                    </div>
                                    {!isCollapsed && pendingEnrollments > 0 && (
                                        <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#F59E0B] text-white">
                                            {pendingEnrollments}
                                        </span>
                                    )}
                                </Link>
                            </li>

                            {/* Students */}
                            <li>
                                <Link
                                    href="/teacher/students"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'دانشجویان' : undefined}
                                    className={navItemClasses(isStudentsActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isStudentsActive)}>
                                            <Users size={18} />
                                        </div>
                                        {!isCollapsed && <span>دانشجویان</span>}
                                    </div>
                                </Link>
                            </li>

                            {/* Quizzes */}
                            <li>
                                <Link
                                    href="/teacher/quizzes"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'آزمون‌ها و کوییزها' : undefined}
                                    className={navItemClasses(isQuizzesActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isQuizzesActive)}>
                                            <HelpCircle size={18} />
                                        </div>
                                        {!isCollapsed && <span>آزمون‌ها و کوییزها</span>}
                                    </div>
                                </Link>
                            </li>

                            {/* Course Chat (contextual) */}
                            <li>
                                <Link
                                    href={currentCourseId ? `/courses/${currentCourseId}/chat` : '/teacher/your-courses'}
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'چت صنف' : undefined}
                                    className={navItemClasses(isChatActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isChatActive)}>
                                            <MessageSquare size={18} />
                                        </div>
                                        {!isCollapsed && <span>چت صنف</span>}
                                    </div>
                                </Link>
                            </li>
                        </ul>
                    </div>

                    {/* SECTION: LIVE CLASSROOM TOOLS (contextual, per-course) */}
                    {currentCourseId && !isCollapsed && (
                        <div className="rounded-2xl border border-[#E5EAF2] dark:border-cyan-500/20 bg-slate-50/60 dark:bg-[#0a1830]/60 p-2">
                            <div className="px-2 pb-2 text-[11px] font-bold tracking-wider text-slate-400 dark:text-cyan-300/80">
                                ابزارهای کلاس (دوره فعال)
                            </div>
                            <ul className="space-y-1">
                                {[
                                    { key: 'sessions',   label: 'کلاس زنده و جلسات', Icon: Video,          tab: 'sessions' },
                                    { key: 'attendance', label: 'حضور و غیاب',       Icon: ClipboardCheck, tab: 'attendance' },
                                    { key: 'classnotes', label: 'یادداشت‌های کلاسی', Icon: NotebookPen,    tab: 'classnotes' },
                                    { key: 'points',     label: 'امتیازدهی سریع',    Icon: Gift,           tab: 'points' },
                                ].map(({ key, label, Icon, tab }) => (
                                    <li key={key}>
                                        <Link
                                            href={`/teacher/courses/${currentCourseId}?tab=${tab}`}
                                            onClick={() => setIsOpen(false)}
                                            className={`flex items-center gap-2 px-2 py-2 rounded-lg text-[11px] font-semibold transition-colors ${
                                                activeTab === tab
                                                    ? 'bg-[#0A58CA]/10 dark:bg-cyan-500/20 text-[#0A58CA] dark:text-cyan-400'
                                                    : 'text-slate-600 dark:text-slate-300 hover:text-[#0A58CA] dark:hover:text-cyan-400 hover:bg-slate-100 dark:hover:bg-cyan-500/10'
                                            }`}
                                        >
                                            <Icon size={14} className="shrink-0 text-[#0A58CA] dark:text-cyan-400" />
                                            <span>{label}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}


                    {/* SECTION: ACCOUNT */}
                    <div>
                        {sectionLabel('حساب کاربری')}
                        <ul className="space-y-1">
                            {/* Notifications */}
                            <li>
                                <Link
                                    href="/teacher/notifications"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'اعلان‌ها' : undefined}
                                    className={navItemClasses(isNotificationsActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isNotificationsActive)}>
                                            <Bell size={18} />
                                        </div>
                                        {!isCollapsed && <span>اعلان‌ها</span>}
                                    </div>
                                    {!isCollapsed && unreadNotifications > 0 && (
                                        <span className="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#EF4444] text-white">
                                            {unreadNotifications}
                                        </span>
                                    )}
                                </Link>
                            </li>

                            {/* Profile */}
                            <li>
                                <Link
                                    href="/profile"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'پروفایل و تنظیمات' : undefined}
                                    className={navItemClasses(isProfileActive)}
                                >
                                    <div className="flex items-center gap-3 min-w-0">
                                        <div className={iconWrapClasses(isProfileActive)}>
                                            <UserCog size={18} />
                                        </div>
                                        {!isCollapsed && <span>پروفایل و تنظیمات</span>}
                                    </div>
                                </Link>
                            </li>

                            {/* Logout via Inertia POST */}
                            <li>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    onClick={() => setIsOpen(false)}
                                    title={isCollapsed ? 'خروج' : undefined}
                                    className="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold text-[#EF4444] dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-500/15 transition-colors group text-right"
                                >
                                    <div className="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-500/20 flex items-center justify-center text-[#EF4444] dark:text-rose-400 group-hover:bg-rose-100 dark:group-hover:bg-rose-500/30 transition-colors shrink-0">
                                        <LogOut size={18} />
                                    </div>
                                    {!isCollapsed && <span>خروج از حساب</span>}
                                </Link>
                            </li>
                        </ul>
                    </div>
                </div>

                {/* Footer User Info */}
                {!isCollapsed && user && user.name && (
                    <div className="p-3 border-t border-[#E5EAF2] dark:border-white/10 bg-[#F5F8FC]/70 dark:bg-[#040e24]/80 mt-auto">
                        <div className="flex items-center gap-3 p-2 rounded-xl bg-white dark:bg-[#071328] border border-[#E5EAF2] dark:border-cyan-500/30 dark:shadow-[0_0_15px_rgba(0,240,255,0.1)] shadow-xs">
                            <div className="relative w-9 h-9 rounded-full overflow-hidden shrink-0 border border-[#0A58CA]/30 dark:border-cyan-500/40">
                                {userAvatar ? (
                                    <img
                                        src={userAvatar}
                                        alt={user.name}
                                        className="w-full h-full object-cover"
                                    />
                                ) : (
                                    <div className="w-full h-full bg-[#0A58CA] dark:bg-cyan-600 text-white flex items-center justify-center font-bold text-xs">
                                        {user.name?.charAt(0) || 'M'}
                                    </div>
                                )}
                                <span className="absolute bottom-0 right-0 w-2.5 h-2.5 bg-emerald-500 rounded-full ring-2 ring-white dark:ring-slate-900" />
                            </div>
                            <div className="flex-1 min-w-0">
                                <p className="text-xs font-bold text-[#111827] dark:text-white truncate leading-tight">
                                    {user.name}
                                </p>
                                <p className="text-[10px] text-slate-400 dark:text-cyan-300/70 truncate" dir="ltr">
                                    {user.email || ''}
                                </p>
                            </div>
                        </div>
                    </div>
                )}
            </aside>
        </>
    );
}
