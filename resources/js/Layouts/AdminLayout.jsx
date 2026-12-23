import React, { useEffect, useState } from 'react';
import { Head, usePage, Link } from '@inertiajs/react';
import Sidebar from '@/Components/Admin/Sidebar';
import Topbar from '@/Components/Admin/Topbar';
import AdminMobileMenu from '@/Components/Admin/AdminMobileMenu';
import AdminChatbot from '@/Components/Admin/AdminChatbot';
import { ThemeProvider, useTheme } from '@/Context/ThemeContext';
import {
    CheckCircle,
    AlertCircle,
    Info,
    X,
    LayoutDashboard,
    GraduationCap,
    Users,
    UserCheck,
    Menu
} from 'lucide-react';

function AdminLayoutContent({ children, title = 'پنل مدیریت ادورا' }) {
    const { isDark } = useTheme();
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [isCollapsed, setIsCollapsed] = useState(() => {
        try {
            return window.localStorage.getItem('edvora:admin:sidebar:collapsed') === '1';
        } catch {
            return false;
        }
    });
    const [mobileMenuOpen, setMobileMenuOpen] = useState(false);

    useEffect(() => {
        try {
            window.localStorage.setItem('edvora:admin:sidebar:collapsed', isCollapsed ? '1' : '0');
        } catch {
            /* storage might be unavailable */
        }
    }, [isCollapsed]);
    const { flash, url } = usePage().props;
    const currentUrl = usePage().url;
    const [showFlash, setShowFlash] = useState(true);

    const isDashboardActive = currentUrl === '/admin' || currentUrl === '/admin/dashboard';
    const isCoursesActive = currentUrl.startsWith('/admin/courses');
    const isStudentsActive = currentUrl.startsWith('/admin/students');
    const isTeachersActive = currentUrl.startsWith('/admin/teachers');

    return (
        <div className={`admin-theme min-h-screen ${isDark ? 'admin-theme-dark' : 'admin-theme-light'} font-sans flex antialiased selection:bg-brand-500 selection:text-white`} dir="rtl">
            <Head title={title} />

            {/* Collapsible Persian / English Sidebar */}
            <Sidebar
                isOpen={sidebarOpen}
                setIsOpen={setSidebarOpen}
                isCollapsed={isCollapsed}
                setIsCollapsed={setIsCollapsed}
            />

            {/* Main Application Area */}
            <div
                className={`admin-main flex-1 flex flex-col min-w-0 transition-colors duration-300 ${
                    isCollapsed ? 'lg:mr-20' : 'lg:mr-72'
                }`}
            >
                {/* Fixed Topbar */}
                <Topbar onToggleSidebar={() => setSidebarOpen(!sidebarOpen)} />

                {/* Flash Messages */}
                {showFlash && (flash?.success || flash?.error || flash?.info) && (
                    <div className="mx-4 sm:mx-8 mt-4">
                        {flash?.success && (
                            <div className="flex items-center justify-between p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-sm">
                                <div className="flex items-center gap-3">
                                    <CheckCircle size={20} className="text-emerald-400 shrink-0" />
                                    <span>{flash.success}</span>
                                </div>
                                <button onClick={() => setShowFlash(false)} className="text-emerald-400 hover:text-emerald-200">
                                    <X size={16} />
                                </button>
                            </div>
                        )}
                        {flash?.error && (
                            <div className="flex items-center justify-between p-4 rounded-2xl bg-rose-500/10 border border-rose-500/30 text-rose-300 text-sm">
                                <div className="flex items-center gap-3">
                                    <AlertCircle size={20} className="text-rose-400 shrink-0" />
                                    <span>{flash.error}</span>
                                </div>
                                <button onClick={() => setShowFlash(false)} className="text-rose-400 hover:text-rose-200">
                                    <X size={16} />
                                </button>
                            </div>
                        )}
                        {flash?.info && (
                            <div className="flex items-center justify-between p-4 rounded-2xl bg-brand-500/10 border border-brand-500/30 text-brand-300 text-sm">
                                <div className="flex items-center gap-3">
                                    <Info size={20} className="text-brand-400 shrink-0" />
                                    <span>{flash.info}</span>
                                </div>
                                <button onClick={() => setShowFlash(false)} className="text-brand-400 hover:text-brand-200">
                                    <X size={16} />
                                </button>
                            </div>
                        )}
                    </div>
                )}

                {/* Main Content Area */}
                <main className="flex-1 w-full min-w-0 max-w-[1920px] mx-auto p-4 sm:p-6 lg:p-8 space-y-8 pb-28 lg:pb-8">
                    {children}
                </main>

                {/* Mobile Floating Bottom Navigation Dock */}
                <nav
                    className={`admin-mobile-dock lg:hidden fixed bottom-[calc(0.75rem+env(safe-area-inset-bottom,0px))] inset-x-3 z-40 backdrop-blur-2xl border rounded-2xl px-1.5 py-1.5 flex items-center justify-between gap-1 transition-colors select-none ${isDark ? 'bg-slate-900/95 border-slate-700/80 text-slate-100 shadow-[0_15px_45px_-5px_rgba(0,0,0,0.65),0_0_20px_rgba(6,182,212,0.15)]' : 'bg-white/95 border-slate-200 text-slate-700 shadow-lg'}`}
                    aria-label="Admin Mobile Navigation Dock"
                >
                    <Link
                        href="/admin/dashboard"
                        className={`admin-mobile-nav-item flex-1 min-w-0 flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl text-center transition-all ${
                            isDashboardActive
                                ? 'admin-mobile-nav-active bg-cyan-500/20 text-cyan-400 border border-cyan-500/35 shadow-[0_0_12px_rgba(6,182,212,0.25)]'
                                : `admin-mobile-nav-inactive ${isDark ? 'text-slate-400 hover:text-slate-200' : 'text-slate-500 hover:text-slate-900'}`
                        }`}
                    >
                        <LayoutDashboard size={20} className={isDashboardActive ? 'text-cyan-400 drop-shadow-[0_0_8px_#00f0ff]' : ''} />
                        <span className="text-[10px] font-bold tracking-tight whitespace-nowrap overflow-hidden text-ellipsis w-full text-center mt-1 leading-none">
                            داشبورد
                        </span>
                        {isDashboardActive && <span className="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-[0_0_8px_#00f0ff] mt-0.5" />}
                    </Link>

                    <Link
                        href="/admin/courses"
                        className={`admin-mobile-nav-item flex-1 min-w-0 flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl text-center transition-all ${
                            isCoursesActive
                                ? 'admin-mobile-nav-active bg-cyan-500/20 text-cyan-400 border border-cyan-500/35 shadow-[0_0_12px_rgba(6,182,212,0.25)]'
                                : `admin-mobile-nav-inactive ${isDark ? 'text-slate-400 hover:text-slate-200' : 'text-slate-500 hover:text-slate-900'}`
                        }`}
                    >
                        <GraduationCap size={20} className={isCoursesActive ? 'text-cyan-400 drop-shadow-[0_0_8px_#00f0ff]' : ''} />
                        <span className="text-[10px] font-bold tracking-tight whitespace-nowrap overflow-hidden text-ellipsis w-full text-center mt-1 leading-none">
                            دوره‌ها
                        </span>
                        {isCoursesActive && <span className="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-[0_0_8px_#00f0ff] mt-0.5" />}
                    </Link>

                    <Link
                        href="/admin/students"
                        className={`admin-mobile-nav-item flex-1 min-w-0 flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl text-center transition-all ${
                            isStudentsActive
                                ? 'admin-mobile-nav-active bg-cyan-500/20 text-cyan-400 border border-cyan-500/35 shadow-[0_0_12px_rgba(6,182,212,0.25)]'
                                : `admin-mobile-nav-inactive ${isDark ? 'text-slate-400 hover:text-slate-200' : 'text-slate-500 hover:text-slate-900'}`
                        }`}
                    >
                        <Users size={20} className={isStudentsActive ? 'text-cyan-400 drop-shadow-[0_0_8px_#00f0ff]' : ''} />
                        <span className="text-[10px] font-bold tracking-tight whitespace-nowrap overflow-hidden text-ellipsis w-full text-center mt-1 leading-none">
                            دانشجویان
                        </span>
                        {isStudentsActive && <span className="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-[0_0_8px_#00f0ff] mt-0.5" />}
                    </Link>

                    <Link
                        href="/admin/teachers"
                        className={`admin-mobile-nav-item flex-1 min-w-0 flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl text-center transition-all ${
                            isTeachersActive
                                ? 'admin-mobile-nav-active bg-cyan-500/20 text-cyan-400 border border-cyan-500/35 shadow-[0_0_12px_rgba(6,182,212,0.25)]'
                                : `admin-mobile-nav-inactive ${isDark ? 'text-slate-400 hover:text-slate-200' : 'text-slate-500 hover:text-slate-900'}`
                        }`}
                    >
                        <UserCheck size={20} className={isTeachersActive ? 'text-cyan-400 drop-shadow-[0_0_8px_#00f0ff]' : ''} />
                        <span className="text-[10px] font-bold tracking-tight whitespace-nowrap overflow-hidden text-ellipsis w-full text-center mt-1 leading-none">
                            اساتید
                        </span>
                        {isTeachersActive && <span className="w-1.5 h-1.5 rounded-full bg-cyan-400 shadow-[0_0_8px_#00f0ff] mt-0.5" />}
                    </Link>

                    <button
                        type="button"
                        onClick={() => setMobileMenuOpen(true)}
                        className="flex-1 min-w-0 flex flex-col items-center justify-center py-1.5 px-0.5 rounded-xl text-center text-slate-400 hover:text-slate-200 transition-all"
                    >
                        <div className="relative">
                            <Menu size={20} />
                            <span className="absolute -top-0.5 -right-0.5 w-1.5 h-1.5 rounded-full bg-cyan-400 animate-ping" />
                        </div>
                        <span className="text-[10px] font-bold tracking-tight whitespace-nowrap overflow-hidden text-ellipsis w-full text-center mt-1 leading-none">
                            منو
                        </span>
                    </button>
                </nav>

                {/* Admin Mobile Application Bottom Sheet Menu */}
                <AdminMobileMenu
                    isOpen={mobileMenuOpen}
                    onClose={() => setMobileMenuOpen(false)}
                />

                {/* Modern Footer */}
                <footer className="admin-footer min-h-16 border-t px-4 sm:px-8 py-3 pb-24 lg:pb-3 flex flex-wrap items-center justify-between gap-x-4 gap-y-1.5 text-[11px] sm:text-xs">
                    <div>
                        © {new Date().getFullYear()} <span className="text-slate-400 font-semibold">Edvora Tech</span> — تمامی حقوق محفوظ است.
                    </div>
                    <div className="flex flex-wrap items-center gap-x-4 gap-y-1">
                        <span className="flex items-center gap-1.5">
                            <span className="w-2 h-2 rounded-full bg-emerald-500 animate-pulse" />
                            سیستم فعال
                        </span>
                        <span>نسخه ۲.۰ SPA</span>
                    </div>
                </footer>

                {/* Admin Personal AI Assistant (Rotating Models) */}
                <AdminChatbot />
            </div>
        </div>
    );
}



export default function AdminLayout(props) {
    return (
        <ThemeProvider>
            <AdminLayoutContent {...props} />
        </ThemeProvider>
    );
}
