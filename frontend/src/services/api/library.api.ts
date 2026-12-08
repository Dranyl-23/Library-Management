import apiClient from './client';
import type {
    ActiveSession,
    AnalyticsSummary,
    AuditLog,
    Author,
    Book,
    BookCopy,
    Borrowing,
    Category,
    Fine,
    Member,
    MemberSummary,
    NotificationPaginatedResponse,
    PaginatedResponse,
    Payment,
    PaymentIntent,
    PendingCounts,
    Permission,
    PublicBook,
    PublicPoliciesPayload,
    Publisher,
    PurchaseRequest,
    Reservation,
    ReturnRecord,
    Role,
    SecurityActivityItem,
    SettingHistoryItem,
    SettingsResponse,
    SystemSettingItem,
    User,
    UserPreferences,
} from '@/types/library';

export const libraryApi = {
    // Public OPAC & Institutional Discovery (Unauthenticated)
    getPublicBooks: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<PublicBook>>('/public/books', { params }).then((r) => r.data),
    getPublicBook: (id: number | string) =>
        apiClient.get<{ data: PublicBook }>(`/public/books/${id}`).then((r) => r.data),
    getPublicCategories: () =>
        apiClient.get<{ data: Category[] }>('/public/categories').then((r) => r.data),
    getPublicAuthors: () =>
        apiClient.get<{ data: Author[] }>('/public/authors').then((r) => r.data),
    getPublicPublishers: () =>
        apiClient.get<{ data: Publisher[] }>('/public/publishers').then((r) => r.data),
    getPublicPolicies: () =>
        apiClient.get<{ data: PublicPoliciesPayload }>('/public/policies').then((r) => r.data),

    // Public Member Self-Registration & Email Verification
    publicRegister: (payload: Record<string, unknown>) =>
        apiClient.post<{ message: string; data: Member }>('/public/register', payload).then((r) => r.data),
    verifyEmail: (id: number | string, hash: string, query: { expires: string; signature: string }) =>
        apiClient.get<{ message: string; data: { email_verified: boolean; requires_approval?: boolean; status: string } }>(
            `/auth/email/verify/${id}/${hash}`,
            { params: query }
        ).then((r) => r.data),
    resendVerification: (payload: { email: string }) =>
        apiClient.post<{ message: string }>('/auth/email/resend', payload).then((r) => r.data),

    // Authentication
    login: (credentials: { email: string; password: string; device_name?: string }) =>
        apiClient.post<{ message: string; data: { user: User; token: string; expires_at?: string | null } }>('/auth/login', credentials).then((r) => r.data),
    logout: () => apiClient.post('/auth/logout').then((r) => r.data),
    me: () => apiClient.get<{ data: User }>('/auth/me').then((r) => r.data),
    updatePassword: (payload: { current_password: string; password: string; password_confirmation: string }) =>
        apiClient.put<{ message: string }>('/auth/password', payload).then((r) => r.data),
    updateAccountProfile: (payload: { name: string; email: string; current_password?: string }) =>
        apiClient.put<{ message: string; email_changed: boolean; data: User }>('/auth/profile', payload).then((r) => r.data),
    updateAccountPreferences: (payload: Partial<UserPreferences>) =>
        apiClient.put<{ message: string; data: User }>('/auth/preferences', payload).then((r) => r.data),
    getActiveSessions: () =>
        apiClient.get<{ data: ActiveSession[] }>('/auth/sessions').then((r) => r.data),
    revokeSession: (tokenId: number) =>
        apiClient.delete<{ message: string }>(`/auth/sessions/${tokenId}`).then((r) => r.data),
    revokeOtherSessions: () =>
        apiClient.delete<{ message: string; data: { revoked_count: number } }>('/auth/sessions').then((r) => r.data),
    getSecurityActivity: () =>
        apiClient.get<{ data: SecurityActivityItem[] }>('/auth/security-activity').then((r) => r.data),
    forgotPassword: (payload: { email: string }) =>
        apiClient.post<{ message: string }>('/auth/forgot-password', payload).then((r) => r.data),
    resetPassword: (payload: { token: string; email: string; password: string; password_confirmation: string }) =>
        apiClient.post<{ message: string }>('/auth/reset-password', payload).then((r) => r.data),

    // In-App Notifications
    getNotifications: (params: Record<string, unknown> = {}) =>
        apiClient.get<NotificationPaginatedResponse>('/notifications', { params }).then((r) => r.data),
    markNotificationRead: (id: string) =>
        apiClient.patch(`/notifications/${id}/read`).then((r) => r.data),
    markAllNotificationsRead: () =>
        apiClient.post<{ message: string; unread_count: number }>('/notifications/read-all').then((r) => r.data),

    // Dashboard, Analytics & Reports
    getDashboardSummary: () => apiClient.get<{ data: Record<string, any> }>('/dashboard/summary').then((r) => r.data),
    getPendingCounts: () => apiClient.get<{ data: PendingCounts }>('/dashboard/pending-counts').then((r) => r.data),
    getAnalytics: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: AnalyticsSummary }>('/reports/analytics', { params }).then((r) => r.data),
    getReport: (type: string, params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<any>>(`/reports/${type}`, { params }).then((r) => r.data),
    exportReport: (type: string, format: 'csv' | 'xlsx' | 'pdf' = 'csv', params: Record<string, unknown> = {}) =>
        apiClient.get<Blob>(`/reports/${type}/export`, { params: { ...params, format }, responseType: 'blob' }).then((r) => r.data),
    exportReportCsv: (type: string, params: Record<string, unknown> = {}) =>
        apiClient.get<Blob>(`/reports/${type}/export`, { params: { ...params, format: 'csv' }, responseType: 'blob' }).then((r) => r.data),

    // Users, Roles & Permissions (Admin)
    getUsers: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<User>>('/users', { params }).then((r) => r.data),
    createUser: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: User }>('/users', payload).then((r) => r.data),
    updateUser: (id: number, payload: Record<string, unknown>) =>
        apiClient.put<{ data: User }>(`/users/${id}`, payload).then((r) => r.data),
    resendUserVerification: (id: number) =>
        apiClient.post<{ message: string }>(`/users/${id}/resend-verification`).then((r) => r.data),
    getRoles: () => apiClient.get<{ data: Role[] }>('/roles').then((r) => r.data),
    getPermissions: () => apiClient.get<{ data: Permission[] }>('/permissions').then((r) => r.data),
    createRole: (payload: { name: string; slug?: string; description?: string; permission_ids?: number[] }) =>
        apiClient.post<{ data: Role }>('/roles', payload).then((r) => r.data),
    updateRolePermissions: (roleId: number, permissionIds: number[]) =>
        apiClient.put<{ data: Role }>(`/roles/${roleId}/permissions`, { permission_ids: permissionIds }).then((r) => r.data),

    // Catalog: Books, Covers, Categories, Authors, Publishers
    getBooks: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Book>>('/books', { params }).then((r) => r.data),
    getBook: (id: number) => apiClient.get<{ data: Book }>(`/books/${id}`).then((r) => r.data),
    createBook: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: Book }>('/books', payload).then((r) => r.data),
    updateBook: (id: number, payload: Record<string, unknown>) =>
        apiClient.put<{ data: Book }>(`/books/${id}`, payload).then((r) => r.data),
    archiveBook: (id: number) => apiClient.patch<{ data: Book }>(`/books/${id}/archive`).then((r) => r.data),
    restoreBook: (id: number) => apiClient.patch<{ data: Book }>(`/books/${id}/restore`).then((r) => r.data),
    uploadBookCover: (id: number, file: File) => {
        const formData = new FormData();
        formData.append('cover', file);
        return apiClient.post<{ data: Book }>(`/books/${id}/cover`, formData, {
            headers: { 'Content-Type': 'multipart/form-data' },
        }).then((r) => r.data);
    },
    removeBookCover: (id: number) =>
        apiClient.delete<{ data: Book }>(`/books/${id}/cover`).then((r) => r.data),

    getCategories: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: Category[] }>('/categories', { params }).then((r) => r.data),
    createCategory: (payload: { name: string; description?: string | null }) =>
        apiClient.post<{ data: Category }>('/categories', payload).then((r) => r.data),
    updateCategory: (id: number, payload: { name?: string; description?: string | null }) =>
        apiClient.put<{ data: Category }>(`/categories/${id}`, payload).then((r) => r.data),
    deleteCategory: (id: number) => apiClient.delete(`/categories/${id}`).then((r) => r.data),

    getAuthors: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: Author[] }>('/authors', { params }).then((r) => r.data),
    createAuthor: (payload: { name: string; biography?: string | null }) =>
        apiClient.post<{ data: Author }>('/authors', payload).then((r) => r.data),
    updateAuthor: (id: number, payload: { name?: string; biography?: string | null }) =>
        apiClient.put<{ data: Author }>(`/authors/${id}`, payload).then((r) => r.data),
    deleteAuthor: (id: number) => apiClient.delete(`/authors/${id}`).then((r) => r.data),

    getPublishers: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: Publisher[] }>('/publishers', { params }).then((r) => r.data),
    createPublisher: (payload: { name: string; address?: string | null; contact_number?: string | null; email?: string | null }) =>
        apiClient.post<{ data: Publisher }>('/publishers', payload).then((r) => r.data),
    updatePublisher: (id: number, payload: Record<string, unknown>) =>
        apiClient.put<{ data: Publisher }>(`/publishers/${id}`, payload).then((r) => r.data),
    deletePublisher: (id: number) => apiClient.delete(`/publishers/${id}`).then((r) => r.data),

    // Physical Inventory: Book Copies
    getBookCopies: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<BookCopy>>('/book-copies', { params }).then((r) => r.data),
    createBookCopy: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: BookCopy }>('/book-copies', payload).then((r) => r.data),
    updateBookCopy: (id: number, payload: Record<string, unknown>) =>
        apiClient.put<{ data: BookCopy }>(`/book-copies/${id}`, payload).then((r) => r.data),

    // Members
    getMembers: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Member>>('/members', { params }).then((r) => r.data),
    getMember: (id: number) => apiClient.get<{ data: Member }>(`/members/${id}`).then((r) => r.data),
    getMemberSummary: (id: number) =>
        apiClient.get<{ data: MemberSummary }>(`/members/${id}/summary`).then((r) => r.data),
    createMember: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: Member }>('/members', payload).then((r) => r.data),
    updateMember: (id: number, payload: Record<string, unknown>) =>
        apiClient.patch<{ data: Member }>(`/members/${id}`, payload).then((r) => r.data),
    approveMember: (id: number) =>
        apiClient.post<{ data: Member }>(`/members/${id}/approve`).then((r) => r.data),
    rejectMember: (id: number, payload: { reason?: string } = {}) =>
        apiClient.post<{ data: Member }>(`/members/${id}/reject`, payload).then((r) => r.data),
    resendMemberVerification: (id: number) =>
        apiClient.post<{ message: string }>(`/members/${id}/resend-verification`).then((r) => r.data),

    // Circulation: Borrowings, Returns, Renewals
    getBorrowings: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Borrowing>>('/borrowings', { params }).then((r) => r.data),
    getBorrowing: (id: number) => apiClient.get<{ data: Borrowing }>(`/borrowings/${id}`).then((r) => r.data),
    checkoutBookCopy: (payload: { member_id: number | string; copy_id: number | string; due_date?: string }) =>
        apiClient.post<{ data: Borrowing }>('/borrowings', payload).then((r) => r.data),
    returnBorrowing: (id: number, payload: { condition_on_return: string; remarks?: string; damage_or_lost_fine_amount?: number }) =>
        apiClient.post<{ data: ReturnRecord }>(`/borrowings/${id}/return`, payload).then((r) => r.data),
    renewBorrowing: (id: number) => apiClient.post<{ data: Borrowing }>(`/borrowings/${id}/renew`).then((r) => r.data),

    // Reservations
    getReservations: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Reservation>>('/reservations', { params }).then((r) => r.data),
    createReservation: (payload: { book_id: number; member_id?: number }) =>
        apiClient.post<{ data: Reservation }>('/reservations', payload).then((r) => r.data),
    cancelReservation: (id: number) => apiClient.post<{ data: Reservation }>(`/reservations/${id}/cancel`).then((r) => r.data),
    fulfillReservation: (id: number, payload: { copy_id?: number } = {}) =>
        apiClient.post<{ data: Borrowing }>(`/reservations/${id}/fulfill`, payload).then((r) => r.data),

    // Fines, Payments, Receipts & Online Payment Gateway
    getFines: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Fine>>('/fines', { params }).then((r) => r.data),
    getFine: (id: number) => apiClient.get<{ data: Fine }>(`/fines/${id}`).then((r) => r.data),
    assessFine: (payload: { borrowing_id: number | string; amount: string | number; reason: string }) =>
        apiClient.post<{ data: Fine }>('/fines', payload).then((r) => r.data),
    recordFinePayment: (fineId: number, payload: { amount: string | number; method: string; reference_number?: string }) =>
        apiClient.post<{ data: Payment }>(`/fines/${fineId}/payments`, payload).then((r) => r.data),
    initiateOnlinePayment: (fineId: number, payload: { idempotency_key?: string; driver?: string } = {}) =>
        apiClient.post<{ data: PaymentIntent }>(`/fines/${fineId}/online-checkout`, payload).then((r) => r.data),
    simulateSandboxPayment: (intentId: number) =>
        apiClient.post<{ data: PaymentIntent }>(`/payments/sandbox/${intentId}/complete`).then((r) => r.data),
    downloadPaymentReceipt: (paymentId: number) =>
        apiClient.get<Blob>(`/payments/${paymentId}/receipt`, { responseType: 'blob' }).then((r) => r.data),
    voidPayment: (paymentId: number, payload: { void_reason: string }) =>
        apiClient.post<{ data: Payment }>(`/payments/${paymentId}/void`, payload).then((r) => r.data),
    waiveFine: (fineId: number, payload: { waiver_remarks: string }) =>
        apiClient.post<{ data: Fine }>(`/fines/${fineId}/waive`, payload).then((r) => r.data),

    // Acquisitions & Purchase Requests
    getPurchaseRequests: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<PurchaseRequest>>('/purchase-requests', { params }).then((r) => r.data),
    createPurchaseRequest: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: PurchaseRequest }>('/purchase-requests', payload).then((r) => r.data),
    approvePurchaseRequest: (id: number, payload: Record<string, unknown> = {}) =>
        apiClient.post<{ data: PurchaseRequest }>(`/purchase-requests/${id}/approve`, payload).then((r) => r.data),
    orderPurchaseRequest: (id: number, payload: Record<string, unknown> = {}) =>
        apiClient.post<{ data: PurchaseRequest }>(`/purchase-requests/${id}/order`, payload).then((r) => r.data),
    receivePurchaseRequest: (id: number, payload: Record<string, unknown> = {}) =>
        apiClient.post<{ data: PurchaseRequest }>(`/purchase-requests/${id}/receive`, payload).then((r) => r.data),
    rejectPurchaseRequest: (id: number, payload: Record<string, unknown> = {}) =>
        apiClient.post<{ data: PurchaseRequest }>(`/purchase-requests/${id}/reject`, payload).then((r) => r.data),

    // System Settings & Audit Logs (Admin)
    getSettings: () => apiClient.get<SettingsResponse>('/settings').then((r) => r.data),
    updateSettings: (payload: { settings: Array<{ setting_key: string; value: string | number | boolean }> }) =>
        apiClient.put<{ data: SystemSettingItem[] }>('/settings', payload).then((r) => r.data),
    resetSettingsDefaults: () =>
        apiClient.post<SettingsResponse>('/settings/reset-defaults').then((r) => r.data),
    sendTestEmail: (payload: { recipient_email?: string } = {}) =>
        apiClient.post<{ message: string; data: { recipient_email: string; mail_mailer: string } }>('/settings/test-email', payload).then((r) => r.data),
    getSettingsHistory: () =>
        apiClient.get<{ data: SettingHistoryItem[] }>('/settings/history').then((r) => r.data),
    getAuditLogs: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<AuditLog>>('/audit-logs', { params }).then((r) => r.data),
};
