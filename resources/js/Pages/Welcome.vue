<template>
    <div class="relative bg-gradient-to-br from-slate-50 to-slate-100 dark:from-slate-900 dark:to-slate-800">
        <!-- Navigation bar -->
        <nav class="bg-white/80 dark:bg-slate-900/80 backdrop-blur-md sticky top-0 z-50 border-b border-slate-200 dark:border-slate-700">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="flex justify-between items-center h-16">
                    <!-- Logo and brand -->
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 bg-gradient-to-br from-blue-600 to-blue-700 rounded-lg flex items-center justify-center">
                            <svg class="w-5 h-5 text-white" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M4 4a2 2 0 012-2h6a2 2 0 012 2v12a1 1 0 110 2h-6a2 2 0 01-2-2V4z"/>
                            </svg>
                        </div>
                        <span class="text-xl font-bold text-slate-900 dark:text-white">SIDMS<span class="text-blue-600">Pro</span></span>
                    </div>

                    <!-- Auth buttons (desktop) -->
                    <div class="hidden sm:flex items-center space-x-4">
                        <Link v-if="!$page.props.auth.user" href="/login" class="px-4 py-2 text-sm font-medium text-slate-700 dark:text-slate-300 hover:text-blue-600 dark:hover:text-blue-400 transition">
                            Log in
                        </Link>
                        <Link v-if="canRegister && !$page.props.auth.user" href="/register" class="px-4 py-2 text-sm font-medium bg-blue-600 text-white rounded-lg hover:bg-blue-700 shadow-sm transition">
                            Get Started
                        </Link>
                        <Link v-if="$page.props.auth.user" href="/dashboard" class="px-4 py-2 text-sm font-medium bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 rounded-lg hover:bg-slate-200 dark:hover:bg-slate-700 transition">
                            Dashboard
                        </Link>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Hero section -->
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-20 lg:py-28">
            <div class="text-center">
                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-extrabold text-slate-900 dark:text-white tracking-tight">
                    Secure Intelligent
                    <span class="text-blue-600">Document Management</span>
                </h1>
                <p class="mt-6 text-xl text-slate-600 dark:text-slate-400 max-w-3xl mx-auto">
                    Military‑grade encryption, AI‑powered insights, and enterprise‑ready security – all in one platform.
                </p>
                <div class="mt-10 flex justify-center gap-4">
                    <Link href="/register" class="px-6 py-3 bg-blue-600 text-white font-semibold rounded-lg shadow-lg hover:bg-blue-700 transition transform hover:scale-105">
                        Start Free Trial
                    </Link>
                    <a href="#features" class="px-6 py-3 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold rounded-lg shadow-lg border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 transition">
                        Learn More
                    </a>
                </div>
            </div>
        </div>

        <!-- Features section -->
        <div id="features" class="bg-white dark:bg-slate-900 py-20">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="text-center mb-12">
                    <h2 class="text-3xl font-bold text-slate-900 dark:text-white">Enterprise‑Grade Features</h2>
                    <p class="mt-4 text-lg text-slate-600 dark:text-slate-400">Everything you need to manage documents securely and intelligently.</p>
                </div>
                <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                    <!-- Feature 1 -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 bg-blue-100 dark:bg-blue-900/30 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 2a8 8 0 100 16 8 8 0 000-16zm0 14a6 6 0 110-12 6 6 0 010 12z"/>
                                <path d="M10 6a1 1 0 00-1 1v3a1 1 0 001 1h2a1 1 0 100-2h-1V7a1 1 0 00-1-1z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">AES‑256‑GCM Encryption</h3>
                        <p class="text-slate-600 dark:text-slate-400">Military‑grade encryption for every file. Data at rest and in transit is fully protected.</p>
                    </div>

                    <!-- Feature 2 -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 bg-purple-100 dark:bg-purple-900/30 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-purple-600 dark:text-purple-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M11 3a1 1 0 10-2 0v1a1 1 0 102 0V3zM8 6a1 1 0 012 0v1a1 1 0 01-2 0V6zM13 6a1 1 0 10-2 0v1a1 1 0 102 0V6zM6 9a1 1 0 012 0v1a1 1 0 01-2 0V9zM12 9a1 1 0 10-2 0v1a1 1 0 102 0V9zM9 12a1 1 0 012 0v1a1 1 0 01-2 0v-1z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">AI‑Powered Insights</h3>
                        <p class="text-slate-600 dark:text-slate-400">Automatic summarization, key information extraction, and semantic search using OpenAI.</p>
                    </div>

                    <!-- Feature 3 -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 bg-green-100 dark:bg-green-900/30 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M4 4a2 2 0 012-2h6a2 2 0 012 2v12a1 1 0 110 2h-6a2 2 0 01-2-2V4z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">Secure File Sharing</h3>
                        <p class="text-slate-600 dark:text-slate-400">Share files with expiration dates, permissions, and complete audit trails.</p>
                    </div>

                    <!-- Feature 4 -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 bg-orange-100 dark:bg-orange-900/30 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-orange-600 dark:text-orange-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 12a2 2 0 100-4 2 2 0 000 4z"/>
                                <path d="M18 10c0 4.42-3.58 8-8 8s-8-3.58-8-8 3.58-8 8-8 8 3.58 8 8zM4 10a6 6 0 1112 0 6 6 0 01-12 0z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">Complete Audit Logs</h3>
                        <p class="text-slate-600 dark:text-slate-400">Every access, download, and modification is logged for compliance and security.</p>
                    </div>

                    <!-- Feature 5 -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 bg-red-100 dark:bg-red-900/30 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-red-600 dark:text-red-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M10 2a8 8 0 100 16 8 8 0 000-16zm0 14a6 6 0 110-12 6 6 0 010 12z"/>
                                <path d="M10 7a1 1 0 00-1 1v2a1 1 0 102 0V8a1 1 0 00-1-1z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">Two‑Factor Authentication</h3>
                        <p class="text-slate-600 dark:text-slate-400">Protect accounts with OTP‑based 2FA for an extra layer of security.</p>
                    </div>

                    <!-- Feature 6 -->
                    <div class="bg-slate-50 dark:bg-slate-800/50 rounded-xl p-6 border border-slate-200 dark:border-slate-700">
                        <div class="w-12 h-12 bg-indigo-100 dark:bg-indigo-900/30 rounded-lg flex items-center justify-center mb-4">
                            <svg class="w-6 h-6 text-indigo-600 dark:text-indigo-400" fill="currentColor" viewBox="0 0 20 20">
                                <path d="M9 2a1 1 0 000 2h2a1 1 0 100-2H9zM4 5a1 1 0 011-1h10a1 1 0 011 1v1a1 1 0 01-1 1H5a1 1 0 01-1-1V5z"/>
                                <path d="M5 8h10v7a1 1 0 01-1 1H6a1 1 0 01-1-1V8z"/>
                            </svg>
                        </div>
                        <h3 class="text-xl font-semibold text-slate-900 dark:text-white mb-2">Role‑Based Access Control</h3>
                        <p class="text-slate-600 dark:text-slate-400">Granular permissions for admin, managers, and regular users.</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- CTA Section -->
        <div class="bg-gradient-to-r from-blue-600 to-indigo-700 py-16">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <h2 class="text-3xl font-bold text-white">Ready to secure your documents?</h2>
                <p class="mt-4 text-lg text-blue-100">Join organizations that trust SIDMS Pro for their document management.</p>
                <div class="mt-8">
                    <Link href="/register" class="inline-block px-8 py-3 bg-white text-blue-700 font-semibold rounded-lg shadow-lg hover:bg-slate-100 transition transform hover:scale-105">
                        Get Started Now
                    </Link>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <footer class="bg-slate-900 text-slate-400 py-12">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                <p>&copy; {{ new Date().getFullYear() }} SIDMS Pro – Secure Intelligent Document Management System. All rights reserved.</p>
            </div>
        </footer>
    </div>
</template>

<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    canRegister: {
        type: Boolean,
        default: true,
    },
});
</script>