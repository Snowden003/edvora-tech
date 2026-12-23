import React, { useEffect, useRef, useState } from 'react';
import { Link, usePage } from '@inertiajs/react';
import { useTheme } from '@/Context/ThemeContext';
import {
    LayoutDashboard,
    GraduationCap,
    BookOpen,
    Users,
    UserCheck,
    Award,
    Sparkles,
    Map,
    Coins,
    MessageSquare,
    Star,
    CalendarDays,
    Settings,
    FolderKanban,
    FileText,
    ChevronLeft,
    ChevronRight,
    ChevronDown,
    Shield,
    LogOut,
    Mail,
    Info,
    Trophy,
    Building,
    QrCode,
    Search,
    SearchX,
    X,
    Clock,
    Bot,
} from 'lucide-react';

const OPEN_GROUPS_STORAGE_KEY = 'edvora:admin:sidebar:open-groups';
const NAV_ITEM_SELECTOR = 'input, textarea, select, [contenteditable="true"]';

const formatNumber = (value) => {
    const number = Number(value);
    if (!Number.isFinite(number)) return value;
    return number.toLocaleString('fa-IR');
};

const shortTitle = (title) => title.replace(/\s*\(.*\)\s*$/, '').trim();

export default function Sidebar({ isOpen, setIsOpen, isCollapsed, setIsCollapsed }) {
    const { url, props } = usePage();
    const { isDark } = useTheme();
    const user = props.auth?.user;
    const badges = props.adminBadges || props.stats || {};
    const pendingTeachersCount = badges.pending_teachers_count || 0;
    const unreadMessagesCount = badges.unread_messages || 0;

    const [searchQuery, setSearchQuery] = useState('');
    const [tooltip, setTooltip] = useState(null);
    const searchRef = useRef(null);

    const navGroups = [
        {
            title: 'داشبورد اصلی',
            tone: 'brand',
            items: [
                {
                    name: 'پیشخوان و آمار',
                    icon: LayoutDashboard,
                    href: '/admin/dashboard',
                    active: url === '/admin' || url === '/admin/dashboard',
                    isSpa: true,
                },
                {
                    name: 'اعضای تیم و کدهای QR',
                    icon: QrCode,
                    href: '/admin/dashboard#team-members',
                    active: false,
                    isSpa: true,
                },
                {
                    name: 'دستیار هوشمند (AI)',
                    icon: Bot,
                    action: 'open-chatbot',
                    active: false,
                },
            ],
        },
        {
            title: 'آموزش و یادگیری',
            tone: 'indigo',
            items: [
                {
                    name: 'دوره‌های آموزشی',
                    icon: GraduationCap,
                    href: '/admin/courses',
                    active: url.startsWith('/admin/courses'),
                    isSpa: true,
                },
                {
                    name: 'کتابخانه و مقالات',
                    icon: BookOpen,
                    href: '/admin/books',
                    active: url.startsWith('/admin/books'),
                    isSpa: true,
                },
            ],
        },
        {
            title: 'جامعه و رویدادها (Community)',
            tone: 'rose',
            items: [
                {
                    name: 'مدیریت رویدادها',
                    icon: CalendarDays,
                    href: '/admin/events',
                    active: url.includes('/admin/events'),
                },
                {
                    name: 'جدول برترین‌ها (Leaderboard)',
                    icon: Trophy,
                    href: '#',
                    active: false,
                    disabled: true,
                },
            ],
        },
        {
            title: 'منابع و مسیر یادگیری (Resources & Roadmap)',
            tone: 'emerald',
            items: [
                {
                    name: 'مراحل نقشه راه (Roadmap)',
                    icon: Map,
                    href: '/admin/roadmap',
                    active: url.startsWith('/admin/roadmap'),
                    isSpa: true,
                },
                {
                    name: 'محتوای فونداسیون (Foundation)',
                    icon: Building,
                    href: '/admin/foundation',
                    active: url.startsWith('/admin/foundation'),
                    isSpa: true,
                },
                {
                    name: 'قوانین و راهنمای امتیازات',
                    icon: Sparkles,
                    href: '/admin/scoring-rules',
                    active: url.startsWith('/admin/scoring-rules'),
                    isSpa: true,
                },
                {
                    name: 'گواهینامه‌ها (Certificates)',
                    icon: Award,
                    href: '/admin/certificates',
                    active: url.startsWith('/admin/certificates'),
                    isSpa: true,
                },
                {
                    name: 'امتیازات کاربران (Points)',
                    icon: Coins,
                    href: '/admin/points',
                    active: url.startsWith('/admin/points'),
                    isSpa: true,
                },
            ],
        },
        {
            title: 'صفحات عمومی (About & Legal)',
            tone: 'sky',
            items: [
                {
                    name: 'درباره ما (About Us)',
                    icon: Info,
                    href: '/admin/company-pages/about',
                    active: url === '/admin/company-pages/about' || url.startsWith('/admin/company-pages/about'),
                    isSpa: true,
                },
                {
                    name: 'داستان ما (Our Story)',
                    icon: BookOpen,
                    href: '/admin/company-pages/story',
                    active: url === '/admin/company-pages/story' || url.startsWith('/admin/company-pages/story'),
                    isSpa: true,
                },
                {
                    name: 'نحوه کار ما (How We Work)',
                    icon: Sparkles,
                    href: '/admin/company-pages/how-we-work',
                    active: url === '/admin/company-pages/how-we-work' || url.startsWith('/admin/company-pages/how-we-work'),
                    isSpa: true,
                },
                {
                    name: 'قوانین و شرایط (Terms)',
                    icon: FileText,
                    href: '/admin/company-pages/terms',
                    active: url === '/admin/company-pages/terms' || url.startsWith('/admin/company-pages/terms'),
                    isSpa: true,
                },
                {
                    name: 'حریم خصوصی (Privacy)',
                    icon: Shield,
                    href: '/admin/company-pages/privacy',
                    active: url === '/admin/company-pages/privacy' || url.startsWith('/admin/company-pages/privacy'),
                    isSpa: true,
                },
            ],
        },
        {
            title: 'ارتباطات و پیام‌ها (Communications)',
            tone: 'pink',
            items: [
                {
                    name: 'پیام‌های تماس (Contact)',
                    icon: MessageSquare,
                    href: '/admin/contact-messages',
                    active: url.startsWith('/admin/contact-messages'),
                    isSpa: true,
                    badge: unreadMessagesCount > 0 ? unreadMessagesCount : null,
                    badgeColor: 'bg-rose-500/15 text-rose-300 border-rose-500/30',
                    badgeDotColor: 'bg-rose-500',
                    badgePulse: true,
                },
                {
                    name: 'نظرات و بازخوردها (Reviews)',
                    icon: Star,
                    href: '/admin/reviews',
                    active: url.startsWith('/admin/reviews'),
                    isSpa: true,
                },
                {
                    name: 'ارسال ایمیل همگانی (Broadcast)',
                    icon: Mail,
                    href: '/admin/broadcast-emails',
                    active: url.startsWith('/admin/broadcast-emails'),
                    isSpa: true,
                },
            ],
        },
        {
            title: 'کاربران و اعضا (Users)',
            tone: 'amber',
            items: [
                {
                    name: 'دانشجویان',
                    icon: Users,
                    href: '/admin/students',
                    active: url.startsWith('/admin/students'),
                    isSpa: true,
                },
                {
                    name: 'اساتید و مدرسان',
                    icon: UserCheck,
                    href: '/admin/teachers',
                    active: url.startsWith('/admin/teachers'),
                    isSpa: true,
                    badge: pendingTeachersCount > 0 ? pendingTeachersCount : null,
                    badgeColor: 'bg-amber-500/15 text-amber-300 border-amber-500/30',
                    badgeDotColor: 'bg-amber-500',
                    badgePulse: true,
                },
            ],
        },
        {
            title: 'تنظیمات و ابزارها (System)',
            tone: 'slate',
            items: [
                {
                    name: 'مدیریت فایل‌ها',
                    icon: FolderKanban,
                    href: '/admin/file-manager',
                    active: url.startsWith('/admin/file-manager'),
                    isSpa: true,
                },
                {
                    name: 'تنظیمات وب‌سایت',
                    icon: Settings,
                    href: '#',
                    active: false,
                    disabled: true,
                },
            ],
        },
    ];

    const activeGroupTitle = navGroups.find((group) => group.items.some((item) => item.active))?.title;

    const [openGroups, setOpenGroups] = useState(() => {
        let stored = null;

        if (typeof window !== 'undefined') {
            try {
                stored = JSON.parse(window.localStorage.getItem(OPEN_GROUPS_STORAGE_KEY) || 'null');
            } catch {
                /* ignore corrupted storage */
            }
        }

        if (Array.isArray(stored)) {
            const initial = stored.filter((title) => typeof title === 'string');
            if (activeGroupTitle && !initial.includes(activeGroupTitle)) {
                initial.push(activeGroupTitle);
            }

            return initial;
        }

        // First visit: show every section so nothing is hidden.
        return navGroups.map((group) => group.title);
    });

    // Keep the group of the current page open when navigating.
    useEffect(() => {
        if (!activeGroupTitle) return;
        setOpenGroups((current) =>
            current.includes(activeGroupTitle) ? current : [...current, activeGroupTitle]
        );
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [url]);

    useEffect(() => {
        try {
            window.localStorage.setItem(OPEN_GROUPS_STORAGE_KEY, JSON.stringify(openGroups));
        } catch {
            /* storage might be unavailable */
        }
    }, [openGroups]);

    // "/" focuses the menu search, like command palettes.
    useEffect(() => {
        const handleShortcut = (event) => {
            if (event.key !== '/' || event.metaKey || event.ctrlKey || event.altKey) return;
            if (document.activeElement?.matches(NAV_ITEM_SELECTOR)) return;
            if (!searchRef.current || !searchRef.current.offsetParent) return;
            event.preventDefault();
            searchRef.current.focus();
        };

        window.addEventListener('keydown', handleShortcut);
        return () => window.removeEventListener('keydown', handleShortcut);
    }, []);

    useEffect(() => {
        setTooltip(null);
    }, [isCollapsed, url]);

    const query = searchQuery.trim().toLowerCase();
    const searchActive = query.length > 0;

    const filteredGroups = navGroups
        .map((group) => {
            if (!searchActive) return group;

            const groupMatches = group.title.toLowerCase().includes(query);
            const items = groupMatches
                ? group.items
                : group.items.filter((item) => item.name.toLowerCase().includes(query));

            return { ...group, items };
        })
        .filter((group) => group.items.length > 0);

    const toggleGroup = (title) => {
        setOpenGroups((current) =>
            current.includes(title) ? current.filter((item) => item !== title) : [...current, title]
        );
    };

    const showTooltip = (event, item) => {
        if (!isCollapsed) return;
        const rect = event.currentTarget.getBoundingClientRect();
        setTooltip({
            label: item.name,
            top: rect.top + rect.height / 2,
            disabled: !!item.disabled,
        });
    };

    const hideTooltip = () => setTooltip(null);

    const userInitial = user?.name ? user.name.charAt(0).toUpperCase() : 'A';

    return (
        <>
            <aside
                aria-label="منوی اصلی مدیریت"
                className={`admin-sidebar hidden lg:flex fixed top-0 bottom-0 right-0 z-40 flex-col backdrop-blur-2xl border-l transition-colors duration-300 ease-in-out select-none shadow-2xl shadow-black/10 ${isDark ? 'admin-sidebar-dark bg-slate-900/95 border-slate-800/80 text-slate-200' : 'admin-sidebar-light bg-white/95 border-slate-200 text-slate-700'}
                ${isCollapsed ? 'w-20 admin-sidebar-collapsed' : 'w-72'}
                `}
            >
                {/* Brand Header with Integrated Collapse Toggle Button */}
                <div className={`admin-sidebar-brand relative overflow-hidden h-20 shrink-0 border-b flex items-center justify-between gap-2 ${isCollapsed ? 'justify-center px-2' : 'px-3.5'} ${isDark ? 'admin-sidebar-brand-dark' : 'admin-sidebar-brand-light'}`}>
                    {!isCollapsed ? (
                        <>
                            <Link href="/admin/dashboard" className="relative z-10 flex items-center gap-3 group overflow-hidden flex-1 min-w-0">
                                <div className="relative shrink-0">
                                    <div className="w-10 h-10 rounded-xl bg-gradient-to-br from-brand-400/70 via-indigo-500/50 to-fuchsia-500/50 p-[1.5px] shadow-lg shadow-brand-500/20 group-hover:scale-105 transition-transform duration-200">
                                        <div className="w-full h-full rounded-[10px] overflow-hidden bg-slate-950 flex items-center justify-center">
                                            <img src="/extension_icon.png" alt="Edvora Tech" className="w-full h-full object-cover" />
                                        </div>
                                    </div>
                                    <span className={`absolute -bottom-0.5 -left-0.5 w-3 h-3 rounded-full bg-emerald-500 border-2 ${isDark ? 'border-slate-950' : 'border-white'}`} />
                                </div>

                                <div className="flex flex-col min-w-0">
                                    <span className={`font-extrabold text-[15px] tracking-tight flex items-center gap-1.5 truncate leading-5 ${isDark ? 'text-white' : 'text-slate-900'}`}>
                                        <span className="truncate">ادوُرا تِک</span>
                                        <span className={`inline-flex items-center gap-0.5 text-[8.5px] font-bold px-1.5 py-[1px] rounded-md border shrink-0 ${isDark ? 'bg-brand-500/15 text-brand-300 border-brand-500/25' : 'bg-brand-500/10 text-brand-700 border-brand-500/20'}`}>
                                            <Shield size={8} />
                                            ADMIN
                                        </span>
                                    </span>
                                    <span className={`text-[10.5px] font-medium truncate mt-0.5 ${isDark ? 'text-slate-400' : 'text-slate-500'}`}>
                                        سامانه مدیریت آموزشگاه
                                    </span>
                                </div>
                            </Link>

                            {/* Collapse Button */}
                            <button
                                type="button"
                                onClick={() => setIsCollapsed(true)}
                                title="جمع کردن منو"
                                className={`relative z-10 w-8 h-8 rounded-xl border flex items-center justify-center transition-all duration-200 active:scale-95 shrink-0 ${isDark ? 'bg-slate-800/80 hover:bg-slate-700 border-slate-700/80 text-slate-400 hover:text-white' : 'bg-slate-100 hover:bg-slate-200 border-slate-200 text-slate-500 hover:text-slate-900'}`}
                            >
                                <ChevronRight size={16} />
                            </button>
                        </>
                    ) : (
                        <button
                            type="button"
                            onClick={() => setIsCollapsed(false)}
                            title="گسترش منو"
                            className="relative z-10 group/brand w-12 h-12 rounded-2xl bg-gradient-to-br from-brand-400/70 via-indigo-500/50 to-fuchsia-500/50 p-[1.5px] shadow-lg shadow-brand-500/20 hover:scale-105 transition-transform"
                        >
                            <span className="block w-full h-full rounded-[14px] overflow-hidden bg-slate-950">
                                <img src="/extension_icon.png" alt="Edvora" className="w-full h-full object-cover" />
                            </span>
                            <span className="absolute inset-0 rounded-2xl bg-slate-950/70 opacity-0 group-hover/brand:opacity-100 transition-opacity flex items-center justify-center">
                                <ChevronLeft size={19} className="text-white" />
                            </span>
                        </button>
                    )}
                </div>

                {/* Menu search */}
                {!isCollapsed && (
                    <div className="px-3 pt-3">
                        <div
                            className={`flex items-center gap-2 px-2.5 h-9 rounded-xl border transition-colors ${
                                isDark
                                    ? 'bg-slate-950/50 border-slate-800 focus-within:border-brand-500/50 focus-within:ring-2 focus-within:ring-brand-500/10'
                                    : 'bg-slate-100/80 border-slate-200 focus-within:border-brand-400 focus-within:ring-2 focus-within:ring-brand-500/10'
                            }`}
                        >
                            <Search size={14} className={`shrink-0 ${isDark ? 'text-slate-500' : 'text-slate-400'}`} />
                            <input
                                ref={searchRef}
                                type="text"
                                value={searchQuery}
                                onChange={(event) => setSearchQuery(event.target.value)}
                                aria-label="جستجوی منوی مدیریت"
                                aria-keyshortcuts="/"
                                onKeyDown={(event) => {
                                    if (event.key === 'Escape') {
                                        setSearchQuery('');
                                        event.currentTarget.blur();
                                    }
                                }}
                                placeholder="جستجوی سریع منو..."
                                className={`flex-1 min-w-0 bg-transparent border-0 p-0 text-[11.5px] focus:ring-0 focus:outline-none ${isDark ? 'text-slate-200 placeholder:text-slate-500' : 'text-slate-700 placeholder:text-slate-400'}`}
                            />
                            {searchActive ? (
                                <button
                                    type="button"
                                    onClick={() => {
                                        setSearchQuery('');
                                        searchRef.current?.focus();
                                    }}
                                    className={`p-0.5 rounded-md transition-colors ${isDark ? 'text-slate-500 hover:text-slate-200' : 'text-slate-400 hover:text-slate-700'}`}
                                    aria-label="پاک کردن جستجو"
                                >
                                    <X size={13} />
                                </button>
                            ) : (
                                <kbd className={`hidden xl:inline-flex items-center justify-center w-4 h-4 rounded border text-[9px] font-mono ${isDark ? 'border-slate-700 bg-slate-800/60 text-slate-500' : 'border-slate-300 bg-white text-slate-400'}`}>
                                    /
                                </kbd>
                            )}
                        </div>
                    </div>
                )}

                {/* Navigation Links (Scrollable) */}
                <nav
                    aria-label="بخش‌های پنل مدیریت"
                    className={`admin-sidebar-nav admin-sidebar-scroll flex-1 overflow-y-auto py-3 space-y-2.5 ${isCollapsed ? 'px-2' : 'px-2.5'} ${isDark ? 'admin-sidebar-nav-dark' : 'admin-sidebar-nav-light'}`}
                    onScroll={hideTooltip}
                >
                    {filteredGroups.map((group, gIdx) => {
                        const isOpen = isCollapsed || searchActive || openGroups.includes(group.title);
                        const groupActive = group.items.some((item) => item.active);

                        return (
                            <div
                                key={group.title}
                                data-tone={group.tone}
                                className={`admin-nav-group ${
                                    isCollapsed && gIdx > 0
                                        ? `mt-1 pt-2.5 border-t ${isDark ? 'border-slate-800/70' : 'border-slate-200'}`
                                        : ''
                                }`}
                            >
                                {!isCollapsed && (
                                    <button
                                        type="button"
                                        onClick={() => toggleGroup(group.title)}
                                        disabled={searchActive}
                                        aria-expanded={isOpen}
                                        title={group.title}
                                        className={`admin-nav-group-header w-full flex items-center justify-between gap-2 px-2 py-1.5 rounded-lg transition-colors ${
                                            isDark
                                                ? 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/40'
                                                : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'
                                        } ${searchActive ? 'cursor-default' : ''}`}
                                    >
                                        <span className="flex items-center gap-2 min-w-0">
                                            <span
                                                className={`admin-nav-group-dot w-1.5 h-1.5 rounded-full shrink-0 ${groupActive ? 'animate-pulse' : ''}`}
                                            />
                                            <span className="text-[11px] font-bold tracking-wide truncate">
                                                {shortTitle(group.title)}
                                            </span>
                                        </span>

                                        <span className="flex items-center gap-1.5 shrink-0">
                                            {(searchActive || !isOpen) && (
                                                <span className="admin-nav-count inline-flex items-center justify-center min-w-[18px] h-[17px] px-1 rounded-md text-[9.5px] font-bold">
                                                    {formatNumber(group.items.length)}
                                                </span>
                                            )}
                                            {!searchActive && (
                                                <ChevronDown
                                                    size={13}
                                                    className={`transition-transform duration-200 ${isOpen ? '' : 'rotate-90'}`}
                                                />
                                            )}
                                        </span>
                                    </button>
                                )}

                                {isOpen && (
                                    <div className={`space-y-0.5 ${!isCollapsed ? 'mt-1' : ''} ${!searchActive ? 'admin-nav-items' : ''}`}>
                                        {group.items.map((item) => {
                                            const Icon = item.icon;
                                            const isDisabled = item.disabled;

                                            const contentClasses = `group relative flex items-center rounded-xl transition-all duration-200 ${
                                                isCollapsed
                                                    ? 'justify-center w-10 h-10 mx-auto'
                                                    : 'gap-2.5 px-2.5 py-1.5'
                                            } ${
                                                isDisabled
                                                    ? `opacity-50 cursor-not-allowed ${isDark ? 'text-slate-500' : 'text-slate-400'}`
                                                    : item.active
                                                    ? 'admin-nav-link admin-nav-active'
                                                    : `admin-nav-link ${isDark ? 'text-slate-300/90 hover:text-white hover:bg-slate-800/50' : 'text-slate-600 hover:text-slate-900 hover:bg-slate-100'}`
                                            }`;

                                            const linkContent = (
                                                <div
                                                    className={contentClasses}
                                                    onMouseEnter={(event) => showTooltip(event, item)}
                                                    onMouseLeave={hideTooltip}
                                                    title={
                                                        isCollapsed
                                                            ? isDisabled
                                                                ? `${item.name} (به زودی)`
                                                                : item.name
                                                            : isDisabled
                                                            ? 'این بخش به زودی فعال می‌شود'
                                                            : undefined
                                                    }
                                                >
                                                    <span
                                                        className={`admin-nav-icon relative flex items-center justify-center rounded-lg border border-transparent transition-all duration-200 shrink-0 ${
                                                            isCollapsed ? 'w-9 h-9' : 'w-8 h-8'
                                                        }`}
                                                    >
                                                        <Icon size={isCollapsed ? 19 : 17} strokeWidth={item.active ? 2.15 : 1.9} />

                                                        {isCollapsed && item.badge > 0 && (
                                                            <span
                                                                className={`absolute -top-0.5 -right-0.5 w-2.5 h-2.5 rounded-full border-2 ${
                                                                    isDark ? 'border-slate-900' : 'border-white'
                                                                } ${item.badgeDotColor || 'bg-rose-500'}`}
                                                            />
                                                        )}
                                                    </span>

                                                    {!isCollapsed && (
                                                        <span
                                                            className={`flex-1 min-w-0 truncate text-[12.5px] leading-5 ${
                                                                item.active ? 'font-extrabold' : 'font-medium'
                                                            }`}
                                                        >
                                                            {item.name}
                                                        </span>
                                                    )}

                                                    {!isCollapsed && !isDisabled && item.badge > 0 && (
                                                        <span
                                                            className={`inline-flex items-center gap-1 px-1.5 h-[18px] rounded-md border text-[10px] font-bold shrink-0 ${item.badgeColor}`}
                                                        >
                                                            {item.badgePulse && <span className="w-1 h-1 rounded-full bg-current animate-pulse" />}
                                                            {formatNumber(item.badge)}
                                                        </span>
                                                    )}

                                                    {!isCollapsed && isDisabled && (
                                                        <span className="shrink-0 text-amber-400/90" title="به زودی فعال می‌شود">
                                                            <Clock size={13} />
                                                        </span>
                                                    )}
                                                </div>
                                            );

                                            if (isDisabled) {
                                                return (
                                                    <div
                                                        key={`${item.name}-${item.href}`}
                                                        className="cursor-not-allowed select-none"
                                                        aria-disabled="true"
                                                        onClick={(event) => event.preventDefault()}
                                                    >
                                                        {linkContent}
                                                    </div>
                                                );
                                            }

                                            if (item.action === 'open-chatbot') {
                                                return (
                                                    <button
                                                        key={`${item.name}-chatbot`}
                                                        type="button"
                                                        aria-label={item.name}
                                                        onClick={() => {
                                                            window.dispatchEvent(new CustomEvent('edvora:admin-chatbot:open'));
                                                            setIsOpen?.(false);
                                                        }}
                                                        className="block w-full text-start focus:outline-none"
                                                    >
                                                        {linkContent}
                                                    </button>
                                                );
                                            }

                                            return item.isSpa ? (
                                                <Link
                                                    key={`${item.name}-${item.href}`}
                                                    href={item.href}
                                                    aria-current={item.active ? 'page' : undefined}
                                                >
                                                    {linkContent}
                                                </Link>
                                            ) : (
                                                <a
                                                    key={`${item.name}-${item.href}`}
                                                    href={item.href}
                                                    target={item.isExternal ? '_blank' : '_self'}
                                                    rel={item.isExternal ? 'noreferrer' : undefined}
                                                    aria-current={item.active ? 'page' : undefined}
                                                >
                                                    {linkContent}
                                                </a>
                                            );
                                        })}
                                    </div>
                                )}
                            </div>
                        );
                    })}

                    {searchActive && filteredGroups.length === 0 && (
                        <div className="px-3 py-10 text-center">
                            <SearchX size={26} className={`mx-auto mb-3 ${isDark ? 'text-slate-600' : 'text-slate-300'}`} />
                            <p className={`text-xs font-bold ${isDark ? 'text-slate-300' : 'text-slate-600'}`}>
                                منویی پیدا نشد
                            </p>
                            <p className={`text-[10px] mt-1 ${isDark ? 'text-slate-500' : 'text-slate-400'}`}>
                                عبارت دیگری را جستجو کنید
                            </p>
                        </div>
                    )}
                </nav>

                {/* Bottom Profile section */}
                <div className={`admin-sidebar-profile p-3 border-t ${isDark ? 'admin-sidebar-profile-dark' : 'admin-sidebar-profile-light'}`}>
                    <div
                        className={`admin-sidebar-user flex items-center gap-2.5 p-2.5 rounded-2xl border ${
                            isCollapsed ? 'flex-col justify-center' : ''
                        } ${isDark ? 'admin-sidebar-user-dark' : 'admin-sidebar-user-light'}`}
                    >
                        <div className="relative shrink-0">
                            <div className="w-9 h-9 rounded-xl bg-gradient-to-br from-indigo-500 via-purple-500 to-fuchsia-500 p-[1.5px] shadow-md">
                                <div className={`w-full h-full rounded-[10px] overflow-hidden flex items-center justify-center font-bold text-sm ${isDark ? 'bg-slate-900 text-white' : 'bg-white text-slate-900'}`}>
                                    {user?.avatar_url ? (
                                        <img src={user.avatar_url} alt={user?.name || 'Admin'} className="w-full h-full object-cover" />
                                    ) : (
                                        userInitial
                                    )}
                                </div>
                            </div>
                            <span
                                className={`absolute -bottom-0.5 -left-0.5 w-3 h-3 rounded-full bg-emerald-500 border-2 ${isDark ? 'border-slate-900' : 'border-white'}`}
                                title="آنلاین"
                            />
                        </div>

                        {!isCollapsed && (
                            <div className="flex-1 min-w-0">
                                <h4 className={`text-[12.5px] font-bold truncate ${isDark ? 'text-slate-200' : 'text-slate-900'}`}>
                                    {user?.name || 'مدیر ارشد'}
                                </h4>
                                <p className={`text-[10px] truncate ${isDark ? 'text-slate-400' : 'text-slate-500'}`}>
                                    {user?.email || 'admin@edvora.org'}
                                </p>
                            </div>
                        )}

                        <Link
                            href="/logout"
                            method="post"
                            as="button"
                            className={`shrink-0 p-1.5 rounded-lg transition-colors ${isDark ? 'text-slate-400 hover:text-rose-400 hover:bg-rose-500/10' : 'text-slate-500 hover:text-rose-500 hover:bg-rose-50'}`}
                            title="خروج از حساب"
                        >
                            <LogOut size={16} />
                        </Link>
                    </div>
                </div>
            </aside>

            {/* Floating tooltip for the collapsed rail */}
            {tooltip && (
                <div
                    className={`fixed z-[60] pointer-events-none -translate-y-1/2 flex items-center gap-2 whitespace-nowrap rounded-xl border px-3 py-1.5 text-[11px] font-bold shadow-2xl ${
                        isDark ? 'bg-slate-800/95 border-slate-600 text-white' : 'bg-white border-slate-200 text-slate-900'
                    }`}
                    style={{ top: tooltip.top, right: 92 }}
                    dir="rtl"
                >
                    <span>{tooltip.label}</span>
                    {tooltip.disabled && (
                        <span className="text-[9px] font-bold px-1.5 py-[1px] rounded bg-amber-500/10 text-amber-400 border border-amber-500/20">
                            به زودی
                        </span>
                    )}
                    <span
                        className={`absolute -right-[5px] top-1/2 -translate-y-1/2 w-2 h-2 rotate-45 border-r border-t ${
                            isDark ? 'bg-slate-800/95 border-slate-600' : 'bg-white border-slate-200'
                        }`}
                    />
                </div>
            )}
        </>
    );
}
