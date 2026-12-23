import React, { useState, useRef, useEffect } from 'react';
import { 
    MessageSquare, 
    X, 
    Send, 
    Bot, 
    User, 
    Loader2, 
    Sparkles, 
    RefreshCw,
    Eraser,
    Minimize2,
    Maximize2
} from 'lucide-react';

const MODELS = [
    'deepseek-v4.1-flash-1017',
    'claude-fable-5.2',
    'gpt-6.2-astra',
    'glm-5.4'
];

const API_BASE_URL = '/admin/chatbot/proxy';
const API_KEY = '';

export default function AdminChatbot() {
    const [isOpen, setIsOpen] = useState(false);
    const [isMinimized, setIsMinimized] = useState(false);
    const [messages, setMessages] = useState([
        { role: 'assistant', content: 'سلام مدیر! چطور می‌تونم امروز کمکت کنم؟ من از مدل‌های پیشرفته AI به صورت چرخشی استفاده می‌کنم.' }
    ]);
    const [input, setInput] = useState('');
    const [isLoading, setIsLoading] = useState(false);
    const [modelIndex, setModelIndex] = useState(0);
    
    const messagesEndRef = useRef(null);

    const scrollToBottom = () => {
        messagesEndRef.current?.scrollIntoView({ behavior: "smooth" });
    };

    useEffect(() => {
        if (isOpen && !isMinimized) {
            scrollToBottom();
        }
    }, [messages, isOpen, isMinimized]);

    // Allow the sidebar (or any other admin UI) to open the assistant.
    useEffect(() => {
        const handleOpen = () => {
            setIsOpen(true);
            setIsMinimized(false);
        };

        window.addEventListener('edvora:admin-chatbot:open', handleOpen);
        return () => window.removeEventListener('edvora:admin-chatbot:open', handleOpen);
    }, []);

    const handleSend = async (e) => {
        e.preventDefault();
        if (!input.trim() || isLoading) return;

        const userMessage = input.trim();
        setInput('');
        setMessages(prev => [...prev, { role: 'user', content: userMessage }]);
        setIsLoading(true);

        const currentModel = MODELS[modelIndex];

        try {
            const response = await fetch(API_BASE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                },
                body: JSON.stringify({
                    model: currentModel,
                    messages: [
                        { role: 'system', content: 'You are a professional assistant in the Edvora Tech Admin Dashboard. Help the admin with management tasks, coding, or data analysis. Respond in Persian.' },
                        ...messages.map(m => ({ role: m.role, content: m.content })).slice(-5), // Keep last 5 for context
                        { role: 'user', content: userMessage }
                    ]
                })
            });

            const data = await response.json();
            
            if (response.ok && data.choices && data.choices[0]) {
                const aiResponse = data.choices[0].message.content;
                setMessages(prev => [...prev, { 
                    role: 'assistant', 
                    content: aiResponse,
                    modelUsed: currentModel 
                }]);
                
                // Rotate model for next request
                setModelIndex((prev) => (prev + 1) % MODELS.length);
            } else {
                throw new Error('پاسخ نامعتبر از سرور');
            }
        } catch (error) {
            console.error("Chatbot Error:", error);
            setMessages(prev => [...prev, { 
                role: 'assistant', 
                content: 'متأسفانه خطایی در برقراری ارتباط با مدل هوش مصنوعی رخ داد. لطفاً دوباره تلاش کنید.',
                isError: true 
            }]);
        } finally {
            setIsLoading(false);
        }
    };

    const clearChat = () => {
        if (confirm('آیا مایل به پاک کردن تاریخچه گفتگو هستید؟')) {
            setMessages([{ role: 'assistant', content: 'سلام! تاریخچه گفتگو پاک شد. چطور می‌تونم کمکت کنم؟' }]);
        }
    };

    return (
        <div className="admin-chatbot-fab fixed bottom-24 lg:bottom-8 left-6 z-[60] flex flex-col items-start" dir="rtl">
            {/* Chat Window */}
            {isOpen && (
                <div className={`mb-4 w-[350px] sm:w-[400px] bg-slate-900/95 backdrop-blur-2xl border border-slate-700/50 rounded-3xl shadow-2xl flex flex-col overflow-hidden transition-all duration-300 ${isMinimized ? 'h-16' : 'h-[500px]'}`}>
                    {/* Header */}
                    <div className="p-4 bg-gradient-to-r from-brand-600 to-indigo-600 flex items-center justify-between text-white shadow-lg shrink-0">
                        <div className="flex items-center gap-3">
                            <div className="w-9 h-9 rounded-xl bg-white/20 flex items-center justify-center animate-pulse">
                                <Sparkles size={18} />
                            </div>
                            <div>
                                <h3 className="text-sm font-black font-display">دستیار هوشمند ادمین</h3>
                                <div className="flex items-center gap-1.5 mt-0.5">
                                    <span className="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse" />
                                    <span className="text-[9px] font-bold text-emerald-100 uppercase tracking-widest">Model: {MODELS[modelIndex].split('-')[0]}</span>
                                </div>
                            </div>
                        </div>
                        <div className="flex items-center gap-1">
                            <button onClick={() => setIsMinimized(!isMinimized)} className="p-1.5 rounded-lg hover:bg-white/20 transition-colors">
                                {isMinimized ? <Maximize2 size={16} /> : <Minimize2 size={16} />}
                            </button>
                            <button onClick={() => setIsOpen(false)} className="p-1.5 rounded-lg hover:bg-white/20 transition-colors">
                                <X size={16} />
                            </button>
                        </div>
                    </div>

                    {!isMinimized && (
                        <>
                            {/* Messages Area */}
                            <div className="flex-1 overflow-y-auto p-4 space-y-4 scrollbar-thin scrollbar-thumb-slate-700 scrollbar-track-transparent">
                                {messages.map((msg, idx) => (
                                    <div key={idx} className={`flex ${msg.role === 'user' ? 'justify-start' : 'justify-end'} animate-in fade-in slide-in-from-bottom-2`}>
                                        <div className={`max-w-[85%] flex gap-2 ${msg.role === 'user' ? 'flex-row' : 'flex-row-reverse'}`}>
                                            <div className={`w-7 h-7 rounded-lg shrink-0 flex items-center justify-center ${msg.role === 'user' ? 'bg-indigo-500/20 text-indigo-400 border border-indigo-500/30' : 'bg-brand-500/20 text-brand-400 border border-brand-500/30'}`}>
                                                {msg.role === 'user' ? <User size={14} /> : <Bot size={14} />}
                                            </div>
                                            <div className={`p-3 rounded-2xl text-xs leading-relaxed shadow-sm ${
                                                msg.role === 'user' 
                                                    ? 'bg-slate-800 text-slate-200 rounded-tr-none' 
                                                    : msg.isError 
                                                        ? 'bg-rose-500/10 text-rose-300 border border-rose-500/20 rounded-tl-none'
                                                        : 'bg-brand-500/10 text-brand-200 border border-brand-500/20 rounded-tl-none'
                                            }`}>
                                                <div className="whitespace-pre-wrap">{msg.content}</div>
                                                {msg.modelUsed && (
                                                    <div className="mt-2 pt-2 border-t border-slate-700/50 text-[8px] font-mono text-slate-500 text-left">
                                                        Sent via: {msg.modelUsed}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                ))}
                                {isLoading && (
                                    <div className="flex justify-end animate-in fade-in">
                                        <div className="bg-slate-800/50 p-3 rounded-2xl rounded-tl-none flex items-center gap-2">
                                            <Loader2 size={14} className="animate-spin text-brand-400" />
                                            <span className="text-[10px] text-slate-400">در حال پردازش پاسخ...</span>
                                        </div>
                                    </div>
                                )}
                                <div ref={messagesEndRef} />
                            </div>

                            {/* Input Area */}
                            <div className="p-4 border-t border-slate-700/50 bg-slate-900/50 shrink-0">
                                <form onSubmit={handleSend} className="flex gap-2">
                                    <button 
                                        type="button"
                                        onClick={clearChat}
                                        title="پاک کردن گفتگو"
                                        className="p-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-slate-400 hover:text-rose-400 border border-slate-700 transition-all shrink-0"
                                    >
                                        <Eraser size={18} />
                                    </button>
                                    <div className="relative flex-1">
                                        <input
                                            type="text"
                                            value={input}
                                            onChange={(e) => setInput(e.target.value)}
                                            placeholder="سوال یا دستور خود را بنویسید..."
                                            className="w-full bg-slate-950 border border-slate-700 rounded-xl px-4 py-2.5 text-xs text-white placeholder-slate-500 focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500/50 transition-all"
                                        />
                                    </div>
                                    <button
                                        type="submit"
                                        disabled={isLoading || !input.trim()}
                                        className="p-2.5 rounded-xl bg-brand-600 hover:bg-brand-500 disabled:opacity-50 disabled:hover:bg-brand-600 text-white shadow-glow transition-all shrink-0 active:scale-95 flex items-center justify-center"
                                    >
                                        <Send size={18} />
                                    </button>
                                </form>
                                <div className="mt-2 flex items-center justify-between text-[8px] text-slate-500 px-1">
                                    <div className="flex items-center gap-1">
                                        <RefreshCw size={8} className={isLoading ? 'animate-spin' : ''} />
                                        <span>چرخش هوشمند فعال است</span>
                                    </div>
                                    <span>Powered by Bansos API</span>
                                </div>
                            </div>
                        </>
                    )}
                </div>
            )}

            {/* Toggle Button */}
            {!isOpen && (
                <button
                    onClick={() => setIsOpen(true)}
                    className="group w-14 h-14 rounded-2xl bg-gradient-to-tr from-brand-600 to-indigo-600 flex items-center justify-center text-white shadow-glow hover:scale-105 transition-all duration-300 relative active:scale-95"
                    title="باز کردن دستیار هوشمند"
                >
                    <div className="absolute inset-0 rounded-2xl bg-brand-400 opacity-20 animate-ping group-hover:hidden" />
                    <MessageSquare size={26} className="relative z-10" />
                    <span className="absolute -top-1 -right-1 w-4 h-4 bg-emerald-500 border-2 border-slate-950 rounded-full" />
                </button>
            )}
        </div>
    );
}
