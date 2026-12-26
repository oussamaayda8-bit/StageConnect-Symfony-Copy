import React, { useState } from 'react';
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  Tooltip,
  CartesianGrid
} from 'recharts';
import {
  LayoutGrid,
  Briefcase,
  Send,
  Bookmark,
  User,
  Settings,
  Search,
  Bell,
  Globe,
  Sparkles,
  ArrowUpRight,
  TrendingUp,
  Clock,
  Calendar,
  CheckCircle2,
  ChevronDown,
  Building2,
  MapPin,
  ExternalLink,
  SlidersHorizontal,
  Download,
  Share2
} from 'lucide-react';

// --- MOCK FINANCIAL & ANALYTICS DATA ---
const analyticsData = [
  { day: 'Lun', views: 34, matches: 12, applications: 2 },
  { day: 'Mar', views: 52, matches: 19, applications: 4 },
  { day: 'Mer', views: 48, matches: 24, applications: 3 },
  { day: 'Jeu', views: 76, matches: 38, applications: 7 },
  { day: 'Ven', views: 92, matches: 45, applications: 6 },
  { day: 'Sam', views: 64, matches: 28, applications: 1 },
  { day: 'Dim', views: 81, matches: 35, applications: 5 }
];

const recommendedInternships = [
  {
    id: 'rec-1',
    title: 'Stagiaire Développeur Full-Stack React & Symfony',
    company: 'Capgemini Maroc',
    location: 'Casablanca (Sidi Maârouf)',
    type: 'PFE / Pré-embauche',
    duration: '6 mois',
    stipend: '6 500 DH / mois',
    matchScore: 96,
    tags: ['React', 'Symfony 7', 'PostgreSQL', 'Docker'],
    postedTime: 'Il y a 2h',
    logoBg: 'bg-blue-600'
  },
  {
    id: 'rec-2',
    title: 'Stage Ingénieur Data Analytics & Machine Learning',
    company: 'OCP Group Digital Hub',
    location: 'Rabat / Hybride',
    type: 'PFE',
    duration: '6 mois',
    stipend: '8 000 DH / mois',
    matchScore: 92,
    tags: ['Python', 'FastAPI', 'PowerBI', 'Tailwind'],
    postedTime: 'Il y a 4h',
    logoBg: 'bg-emerald-600'
  },
  {
    id: 'rec-3',
    title: 'Stage UI/UX & Frontend Developer (Next.js)',
    company: 'Maroc Telecom Innovation Lab',
    location: 'Rabat (Agdal)',
    type: 'Stage Technique',
    duration: '3 mois',
    stipend: '5 000 DH / mois',
    matchScore: 88,
    tags: ['Next.js', 'TypeScript', 'Figma', 'Tailwind'],
    postedTime: 'Hier',
    logoBg: 'bg-purple-600'
  }
];

export default function StageConnectDashboard() {
  const [activeTab, setActiveTab] = useState('overview');
  const [timeRange, setTimeRange] = useState('7d');
  const [language, setLanguage] = useState('FR');
  const [searchQuery, setSearchQuery] = useState('');
  const [bookmarked, setBookmarked] = useState({});

  const toggleBookmark = (id) => {
    setBookmarked((prev) => ({ ...prev, [id]: !prev[id] }));
  };

  const navItems = [
    { id: 'overview', label: 'Vue d’ensemble', icon: LayoutGrid },
    { id: 'internships', label: 'Offres de Stage', icon: Briefcase },
    { id: 'applications', label: 'Mes Candidatures', icon: Send, badge: 12 },
    { id: 'saved', label: 'Stages Sauvegardés', icon: Bookmark },
    { id: 'profile', label: 'Mon Profil & CV', icon: User },
    { id: 'settings', label: 'Paramètres', icon: Settings }
  ];

  return (
    <div className="min-h-screen bg-[#F8FAFC] text-slate-800 flex font-sans antialiased selection:bg-blue-100 selection:text-blue-900">
      {/* =========================================================================
          1. NARROW VERTICAL ICON SIDEBAR (LEFT)
          Ultra-slim dark blue vertical dock with glowing active indicators & tooltips
         ========================================================================= */}
      <aside className="w-[74px] bg-[#0A101D] border-r border-slate-800/80 flex flex-col items-center py-6 fixed top-0 bottom-0 left-0 z-50 justify-between select-none shadow-xl">
        {/* Top Logo Emblem */}
        <div className="flex flex-col items-center gap-7 w-full">
          <div className="relative group cursor-pointer">
            <div className="w-11 h-11 rounded-2xl bg-gradient-to-tr from-blue-600 to-cyan-400 p-[2px] shadow-[0_0_20px_rgba(37,99,235,0.45)] transition-transform duration-300 group-hover:scale-105">
              <div className="w-full h-full bg-[#0A101D] rounded-[14px] flex items-center justify-center text-white font-black text-lg tracking-tighter">
                SC
              </div>
            </div>
            {/* Tooltip */}
            <div className="absolute left-[82px] top-1/2 -translate-y-1/2 px-3 py-1.5 bg-slate-900 text-white text-xs font-semibold rounded-lg shadow-lg opacity-0 pointer-events-none group-hover:opacity-100 transition-all duration-200 whitespace-nowrap z-50 border border-slate-700/60">
              StageConnect Platform
              <div className="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 border-l border-b border-slate-700/60 rotate-45" />
            </div>
          </div>

          {/* Icon Navigation List */}
          <nav className="flex flex-col items-center gap-3 w-full px-2">
            {navItems.map((item) => {
              const Icon = item.icon;
              const isActive = activeTab === item.id;
              return (
                <div key={item.id} className="relative group w-full flex justify-center">
                  <button
                    onClick={() => setActiveTab(item.id)}
                    className={`relative w-11 h-11 rounded-xl flex items-center justify-center transition-all duration-200 ${isActive
                      ? 'bg-blue-600/20 text-blue-400 shadow-[0_0_15px_rgba(59,130,246,0.25)] ring-1 ring-blue-500/50'
                      : 'text-slate-400 hover:text-slate-200 hover:bg-slate-800/60'
                      }`}
                    aria-label={item.label}
                  >
                    {/* Glowing Active Border Line Indicator */}
                    {isActive && (
                      <span className="absolute -left-2 top-2 bottom-2 w-1.5 bg-blue-500 rounded-r-full shadow-[0_0_10px_#3b82f6]" />
                    )}

                    <Icon className="w-5 h-5 transition-transform duration-200 group-hover:scale-110" />

                    {/* Numeric Badge counter */}
                    {item.badge && (
                      <span className="absolute -top-1 -right-1 w-4 h-4 bg-blue-600 text-[10px] font-bold text-white rounded-full flex items-center justify-center ring-2 ring-[#0A101D]">
                        {item.badge}
                      </span>
                    )}
                  </button>

                  {/* Tooltip on hover */}
                  <div className="absolute left-[78px] top-1/2 -translate-y-1/2 px-3 py-1.5 bg-slate-900 text-slate-100 text-xs font-semibold rounded-lg shadow-xl opacity-0 pointer-events-none group-hover:opacity-100 group-hover:translate-x-1 transition-all duration-200 whitespace-nowrap z-50 border border-slate-700/60">
                    {item.label}
                    <div className="absolute -left-1 top-1/2 -translate-y-1/2 w-2 h-2 bg-slate-900 border-l border-b border-slate-700/60 rotate-45" />
                  </div>
                </div>
              );
            })}
          </nav>
        </div>

        {/* Bottom User / Quick Action */}
        <div className="flex flex-col items-center gap-4 w-full">
          <div className="relative group">
            <button className="w-10 h-10 rounded-xl bg-gradient-to-tr from-slate-800 to-slate-700 text-slate-300 flex items-center justify-center hover:text-white transition ring-1 ring-slate-700/50">
              <Share2 className="w-4 h-4" />
            </button>
            <div className="absolute left-[78px] top-1/2 -translate-y-1/2 px-3 py-1.5 bg-slate-900 text-slate-100 text-xs font-semibold rounded-lg shadow-xl opacity-0 pointer-events-none group-hover:opacity-100 group-hover:translate-x-1 transition-all duration-200 whitespace-nowrap z-50 border border-slate-700/60">
              Partager mon profil
            </div>
          </div>

          <div className="w-10 h-10 rounded-full bg-gradient-to-br from-blue-500 to-indigo-600 text-white font-bold text-xs flex items-center justify-center shadow-md ring-2 ring-blue-500/30 cursor-pointer">
            OE
          </div>
        </div>
      </aside>

      {/* =========================================================================
          MAIN CONTAINER (Header + Content) with offset for slim sidebar
         ========================================================================= */}
      <div className="flex-1 flex flex-col pl-[74px]">
        {/* =======================================================================
            2. HEADER NAVIGATION (TOP)
           ======================================================================= */}
        <header className="h-[70px] bg-white/85 backdrop-blur-md border-b border-slate-200/80 px-8 flex items-center justify-between sticky top-0 z-40 transition-all">
          {/* Top-Left Brand & Subtitle */}
          <div className="flex items-center gap-3">
            <div className="flex items-baseline gap-1.5">
              <span className="text-xl font-black tracking-tight text-slate-900">
                Stage<span className="text-blue-600">Connect</span>
              </span>
              <span className="text-[10px] font-extrabold uppercase tracking-wider bg-blue-50 text-blue-600 px-2 py-0.5 rounded-md border border-blue-200/60">
                Analytics
              </span>
            </div>
          </div>

          {/* Centered Search Bar */}
          <div className="flex-1 max-w-md mx-8">
            <div className="relative flex items-center">
              <Search className="w-4 h-4 text-slate-400 absolute left-3.5 pointer-events-none" />
              <input
                type="text"
                placeholder="Rechercher une offre, une compétence, une entreprise..."
                value={searchQuery}
                onChange={(e) => setSearchQuery(e.target.value)}
                className="w-full bg-slate-100/80 hover:bg-slate-100 focus:bg-white text-xs font-medium text-slate-800 placeholder-slate-400 pl-10 pr-14 py-2.5 rounded-xl border border-slate-200/60 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all"
              />
              <div className="absolute right-2.5 flex items-center gap-0.5 pointer-events-none text-[10px] font-bold text-slate-400 bg-white border border-slate-200 px-1.5 py-0.5 rounded-md shadow-2xs">
                <span>⌘</span>
                <span>K</span>
              </div>
            </div>
          </div>

          {/* Right Action Icons & User Menu */}
          <div className="flex items-center gap-3">
            {/* Language Switcher Pill */}
            <div className="flex items-center p-0.5 bg-slate-100 border border-slate-200/80 rounded-xl text-xs font-bold text-slate-600">
              <button
                onClick={() => setLanguage('FR')}
                className={`px-2.5 py-1 rounded-lg transition-all ${language === 'FR'
                  ? 'bg-white text-blue-600 shadow-xs'
                  : 'text-slate-500 hover:text-slate-800'
                  }`}
              >
                FR
              </button>
              <button
                onClick={() => setLanguage('AR')}
                className={`px-2.5 py-1 rounded-lg transition-all ${language === 'AR'
                  ? 'bg-white text-blue-600 shadow-xs'
                  : 'text-slate-500 hover:text-slate-800'
                  }`}
              >
                العربية
              </button>
            </div>

            {/* Notification Bell with Badge */}
            <button className="relative w-9 h-9 rounded-xl border border-slate-200/80 hover:bg-slate-50 flex items-center justify-center text-slate-600 hover:text-slate-900 transition">
              <Bell className="w-4 h-4" />
              <span className="absolute top-1.5 right-1.5 w-2 h-2 bg-blue-600 rounded-full ring-2 ring-white animate-pulse" />
            </button>

            {/* Divider */}
            <div className="h-6 w-[1px] bg-slate-200 mx-1" />

            {/* User Profile Capsule Menu */}
            <div className="flex items-center gap-2.5 pl-1 cursor-pointer group">
              <div className="w-9 h-9 rounded-xl bg-gradient-to-tr from-slate-900 to-blue-900 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                OE
              </div>
              <div className="hidden lg:block text-left">
                <div className="text-xs font-bold text-slate-900 group-hover:text-blue-600 transition">
                  Oussama E.
                </div>
                <div className="text-[11px] text-slate-400 font-medium">EMSI Casablanca • Ingénierie</div>
              </div>
              <ChevronDown className="w-3.5 h-3.5 text-slate-400 group-hover:text-slate-700 transition" />
            </div>
          </div>
        </header>

        {/* =======================================================================
            3. MAIN BODY & ANALYTICS DASHBOARD
           ======================================================================= */}
        <main className="p-8 max-w-7xl w-full mx-auto space-y-8">
          {/* Top Title Bar with Time Filters */}
          <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div>
              <div className="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-blue-50 border border-blue-200/70 text-blue-700 text-xs font-bold mb-1.5">
                <Sparkles className="w-3.5 h-3.5" />
                <span>Session d'automne 2026 active</span>
              </div>
              <h1 className="text-2xl sm:text-3xl font-black tracking-tight text-slate-900">
                Tableau de Bord Étudiant
              </h1>
              <p className="text-sm text-slate-500 font-medium mt-0.5">
                Suivi en temps réel de votre attractivité auprès des recruteurs et des offres PFE.
              </p>
            </div>

            {/* Financial-style Time Filter Pills */}
            <div className="flex items-center gap-2">
              <div className="flex items-center p-1 bg-white border border-slate-200/80 rounded-xl shadow-2xs text-xs font-semibold text-slate-600">
                {['24h', '7d', '30d', '90d'].map((range) => (
                  <button
                    key={range}
                    onClick={() => setTimeRange(range)}
                    className={`px-3 py-1.5 rounded-lg transition-all ${timeRange === range
                      ? 'bg-slate-900 text-white shadow-xs'
                      : 'text-slate-500 hover:text-slate-900'
                      }`}
                  >
                    {range === '24h' ? '24h' : range === '7d' ? '7 Jours' : range === '30d' ? '1 Mois' : 'Trimestre'}
                  </button>
                ))}
              </div>

              <button className="flex items-center gap-1.5 px-3 py-2 bg-white border border-slate-200/80 hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-bold shadow-2xs transition">
                <Download className="w-3.5 h-3.5 text-slate-500" />
                <span>Rapport</span>
              </button>
            </div>
          </div>

          {/* =====================================================================
              ANALYTICS & PROGRESS GRID (Hero Card + 3 Secondary Cards)
             ===================================================================== */}
          <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
            {/* HERO STAT CARD: Total Applications with Blue Gradient & Wave Sparkline */}
            <div className="relative overflow-hidden rounded-2xl bg-gradient-to-br from-blue-600 via-blue-700 to-indigo-900 text-white p-6 shadow-xl shadow-blue-600/15 flex flex-col justify-between group">
              {/* Background Glow */}
              <div className="absolute -right-8 -top-8 w-36 h-36 bg-blue-400/20 rounded-full blur-2xl pointer-events-none" />

              <div>
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold tracking-wider uppercase text-blue-200">
                    Candidatures Totales
                  </span>
                  <span className="inline-flex items-center gap-1 bg-white/15 backdrop-blur-md px-2 py-0.5 rounded-full text-[11px] font-extrabold text-white border border-white/20">
                    <TrendingUp className="w-3 h-3 text-emerald-300" />
                    <span>+24.5%</span>
                  </span>
                </div>

                <div className="text-4xl font-black tracking-tight mt-3">28</div>
                <div className="text-xs text-blue-100/90 font-medium mt-1">
                  19 vues par les recruteurs cette semaine
                </div>
              </div>

              {/* Mini Wave Trend Sparkline SVG */}
              <div className="mt-4 pt-3 border-t border-white/10 flex items-center justify-between">
                <div className="w-32 h-9">
                  <svg className="w-full h-full overflow-visible" viewBox="0 0 120 35">
                    <defs>
                      <linearGradient id="waveGrad" x1="0" y1="0" x2="0" y2="1">
                        <stop offset="0%" stopColor="#60A5FA" stopOpacity="0.5" />
                        <stop offset="100%" stopColor="#60A5FA" stopOpacity="0.0" />
                      </linearGradient>
                    </defs>
                    <path
                      d="M0,28 Q20,10 40,22 T80,12 T120,6 L120,35 L0,35 Z"
                      fill="url(#waveGrad)"
                    />
                    <path
                      d="M0,28 Q20,10 40,22 T80,12 T120,6"
                      fill="none"
                      stroke="#93C5FD"
                      strokeWidth="2.5"
                      strokeLinecap="round"
                    />
                    <circle cx="120" cy="6" r="3.5" fill="#FFFFFF" />
                  </svg>
                </div>
                <button className="text-[11px] font-bold text-white/90 hover:text-white flex items-center gap-1 hover:underline">
                  Détails <ArrowUpRight className="w-3 h-3" />
                </button>
              </div>
            </div>

            {/* SECONDARY CARD 1: Entretiens Programmés */}
            <div className="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-all">
              <div>
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-slate-500 uppercase tracking-wider">
                    Entretiens Confirmés
                  </span>
                  <div className="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center font-bold">
                    <Calendar className="w-4 h-4" />
                  </div>
                </div>

                <div className="text-3xl font-black text-slate-900 mt-2">3</div>
                <div className="inline-flex items-center gap-1.5 text-xs font-semibold text-purple-700 bg-purple-50 px-2 py-0.5 rounded-md mt-2">
                  <Clock className="w-3 h-3" />
                  <span>Prochain : Demain 14h30</span>
                </div>
              </div>

              <div className="text-xs text-slate-400 font-medium pt-3 border-t border-slate-100 flex items-center justify-between">
                <span>Capgemini & OCP</span>
                <span className="text-emerald-600 font-bold">+2 cette semaine</span>
              </div>
            </div>

            {/* SECONDARY CARD 2: En cours d'examen */}
            <div className="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-all">
              <div>
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-slate-500 uppercase tracking-wider">
                    En Cours d'Examen
                  </span>
                  <div className="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center font-bold">
                    <Clock className="w-4 h-4" />
                  </div>
                </div>

                <div className="text-3xl font-black text-slate-900 mt-2">8</div>
                <div className="text-xs text-slate-500 font-medium mt-1">
                  Délai moyen de retour : <strong className="text-slate-800">3.8 jours</strong>
                </div>
              </div>

              <div className="text-xs text-slate-400 font-medium pt-3 border-t border-slate-100 flex items-center justify-between">
                <span>Taux de réponse : 72%</span>
                <span className="text-blue-600 font-bold">Optimal</span>
              </div>
            </div>

            {/* SECONDARY CARD 3: Complétion du Profil avec Linear Progress Bar */}
            <div className="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs flex flex-col justify-between hover:border-slate-300 transition-all">
              <div>
                <div className="flex items-center justify-between">
                  <span className="text-xs font-bold text-slate-500 uppercase tracking-wider">
                    Score du Profil
                  </span>
                  <div className="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center font-bold">
                    <CheckCircle2 className="w-4 h-4" />
                  </div>
                </div>

                <div className="flex items-baseline gap-2 mt-2">
                  <span className="text-3xl font-black text-slate-900">88%</span>
                  <span className="text-xs font-bold text-emerald-600">Niveau Avancé</span>
                </div>

                {/* Smooth Animated Linear Progress Bar */}
                <div className="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden mt-3 p-[1px]">
                  <div
                    className="h-full rounded-full bg-gradient-to-r from-blue-600 via-indigo-600 to-emerald-500 transition-all duration-1000 ease-out"
                    style={{ width: '88%' }}
                  />
                </div>
              </div>

              <div className="text-xs text-slate-500 font-medium pt-3 border-t border-slate-100 flex items-center justify-between">
                <span>Ajouter GitHub (+8%)</span>
                <button className="text-blue-600 font-bold hover:underline">Compléter</button>
              </div>
            </div>
          </div>

          {/* =====================================================================
              INTERACTIVE ANALYTICS SECTION: Clean Line / Area Chart
             ===================================================================== */}
          <div className="bg-white rounded-2xl p-6 border border-slate-200/80 shadow-xs space-y-6">
            <div className="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
              <div>
                <h3 className="text-lg font-black text-slate-900 tracking-tight flex items-center gap-2">
                  <span>Vues du Profil & Taux de Matching</span>
                  <span className="text-xs px-2 py-0.5 rounded-md bg-blue-50 text-blue-600 font-bold border border-blue-100">
                    Live Feed
                  </span>
                </h3>
                <p className="text-xs text-slate-500 font-medium mt-0.5">
                  Comparaison entre les visites de recruteurs et les opportunités dépassant 85% de score.
                </p>
              </div>

              {/* Legend with Metrics */}
              <div className="flex items-center gap-5 text-xs font-bold">
                <div className="flex items-center gap-2">
                  <span className="w-3 h-3 rounded-md bg-blue-600 shadow-2xs" />
                  <span className="text-slate-600">Vues Recruteurs (447)</span>
                </div>
                <div className="flex items-center gap-2">
                  <span className="w-3 h-3 rounded-md bg-indigo-500 shadow-2xs" />
                  <span className="text-slate-600">Matchs Qualifiés (200)</span>
                </div>
              </div>
            </div>

            {/* Recharts Area Chart */}
            <div className="h-72 w-full">
              <ResponsiveContainer width="100%" height="100%">
                <AreaChart data={analyticsData} margin={{ top: 10, right: 10, left: -20, bottom: 0 }}>
                  <defs>
                    <linearGradient id="colorViews" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#2563EB" stopOpacity={0.25} />
                      <stop offset="95%" stopColor="#2563EB" stopOpacity={0.0} />
                    </linearGradient>
                    <linearGradient id="colorMatches" x1="0" y1="0" x2="0" y2="1">
                      <stop offset="5%" stopColor="#6366F1" stopOpacity={0.2} />
                      <stop offset="95%" stopColor="#6366F1" stopOpacity={0.0} />
                    </linearGradient>
                  </defs>
                  <CartesianGrid strokeDasharray="3 3" vertical={false} stroke="#F1F5F9" />
                  <XAxis
                    dataKey="day"
                    axisLine={false}
                    tickLine={false}
                    tick={{ fill: '#64748B', fontSize: 12, fontWeight: 600 }}
                  />
                  <YAxis
                    axisLine={false}
                    tickLine={false}
                    tick={{ fill: '#64748B', fontSize: 12 }}
                  />
                  <Tooltip
                    contentStyle={{
                      backgroundColor: '#0F172A',
                      borderRadius: '12px',
                      border: '1px solid #1E293B',
                      boxShadow: '0 10px 25px -5px rgba(0, 0, 0, 0.3)',
                      color: '#FFFFFF',
                      fontSize: '12px',
                      fontWeight: 600
                    }}
                    labelStyle={{ color: '#94A3B8', marginBottom: '4px' }}
                  />
                  <Area
                    type="monotone"
                    dataKey="views"
                    stroke="#2563EB"
                    strokeWidth={3}
                    fillOpacity={1}
                    fill="url(#colorViews)"
                    name="Vues Recruteurs"
                  />
                  <Area
                    type="monotone"
                    dataKey="matches"
                    stroke="#6366F1"
                    strokeWidth={2.5}
                    strokeDasharray="4 4"
                    fillOpacity={1}
                    fill="url(#colorMatches)"
                    name="Matchs Qualifiés"
                  />
                </AreaChart>
              </ResponsiveContainer>
            </div>
          </div>

          {/* =====================================================================
              4. RECOMMENDED INTERNSHIP CARDS GRID
             ===================================================================== */}
          <div className="space-y-4">
            <div className="flex items-center justify-between">
              <div>
                <h3 className="text-xl font-black text-slate-900 tracking-tight">
                  Stages Recommandés pour Vous
                </h3>
                <p className="text-xs text-slate-500 font-medium">
                  Algorithme de compatibilité basé sur vos compétences vérifiées à l'EMSI.
                </p>
              </div>

              <button className="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 hover:underline">
                Voir toutes les 34 offres recommandées &rarr;
              </button>
            </div>

            {/* Grid of Clean White Cards */}
            <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
              {recommendedInternships.map((internship) => {
                const isBookmarked = bookmarked[internship.id];
                return (
                  <div
                    key={internship.id}
                    className="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs hover:shadow-md hover:border-blue-300 transition-all flex flex-col justify-between group"
                  >
                    <div>
                      {/* Top Row: Company Badge + Match Percentage */}
                      <div className="flex items-start justify-between gap-3">
                        <div className="flex items-center gap-3">
                          <div
                            className={`w-11 h-11 rounded-xl ${internship.logoBg} text-white font-extrabold text-sm flex items-center justify-center shadow-xs flex-shrink-0`}
                          >
                            <Building2 className="w-5 h-5" />
                          </div>
                          <div>
                            <h4 className="text-xs font-bold text-slate-800 line-clamp-1">
                              {internship.company}
                            </h4>
                            <div className="flex items-center gap-1 text-[11px] text-slate-400 mt-0.5">
                              <MapPin className="w-3 h-3" />
                              <span>{internship.location}</span>
                            </div>
                          </div>
                        </div>

                        {/* Match Percentage Pill */}
                        <span
                          className={`inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-black shadow-2xs ${internship.matchScore >= 95
                            ? 'bg-emerald-50 text-emerald-700 border border-emerald-200'
                            : internship.matchScore >= 90
                              ? 'bg-blue-50 text-blue-700 border border-blue-200'
                              : 'bg-purple-50 text-purple-700 border border-purple-200'
                            }`}
                        >
                          <Sparkles className="w-3 h-3" />
                          <span>{internship.matchScore}% Match</span>
                        </span>
                      </div>

                      {/* Internship Title */}
                      <h4 className="text-sm font-extrabold text-slate-900 group-hover:text-blue-600 transition-colors mt-4 line-clamp-2 leading-snug">
                        {internship.title}
                      </h4>

                      {/* Stipend & Contract Badges */}
                      <div className="flex items-center gap-2 mt-3 flex-wrap">
                        <span className="text-[11px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md">
                          {internship.type}
                        </span>
                        <span className="text-[11px] font-bold text-slate-700 bg-slate-100 px-2 py-0.5 rounded-md">
                          {internship.duration}
                        </span>
                        <span className="text-[11px] font-extrabold text-emerald-700 bg-emerald-50/80 px-2 py-0.5 rounded-md">
                          {internship.stipend}
                        </span>
                      </div>

                      {/* Tech Stack Tags */}
                      <div className="flex items-center gap-1.5 mt-3.5 flex-wrap">
                        {internship.tags.map((tag) => (
                          <span
                            key={tag}
                            className="text-[10px] font-semibold text-slate-600 bg-slate-50 border border-slate-200/80 px-2 py-0.5 rounded-md"
                          >
                            {tag}
                          </span>
                        ))}
                      </div>
                    </div>

                    {/* Bottom Action Footer */}
                    <div className="mt-5 pt-3.5 border-t border-slate-100 flex items-center justify-between gap-2">
                      <span className="text-[11px] font-medium text-slate-400">
                        {internship.postedTime}
                      </span>

                      <div className="flex items-center gap-2">
                        {/* Bookmark Button */}
                        <button
                          onClick={() => toggleBookmark(internship.id)}
                          className={`p-2 rounded-xl border transition ${isBookmarked
                            ? 'bg-blue-50 text-blue-600 border-blue-200'
                            : 'border-slate-200/80 text-slate-400 hover:text-slate-700 hover:bg-slate-50'
                            }`}
                          aria-label="Sauvegarder"
                        >
                          <Bookmark className={`w-3.5 h-3.5 ${isBookmarked ? 'fill-current' : ''}`} />
                        </button>

                        {/* Quick Apply Button */}
                        <button className="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold transition shadow-xs flex items-center gap-1.5">
                          <span>Postuler</span>
                          <ExternalLink className="w-3 h-3" />
                        </button>
                      </div>
                    </div>
                  </div>
                );
              })}
            </div>
          </div>
        </main>
      </div>
    </div>
  );
}
