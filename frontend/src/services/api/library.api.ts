import apiClient from './client';
import type {
    AuditLog,
    Author,
    Book,
    BookCopy,
    Borrowing,
    Category,
    Fine,
    Member,
    NotificationPaginatedResponse,
    PaginatedResponse,
    Payment,
    Publisher,
    Reservation,
    ReturnRecord,
    Role,
    SystemSettingItem,
    User,
} from '@/types/library';

export const libraryApi = {
    // Authentication
    login: (credentials: { email: string; password: string; device_name?: string }) =>
        apiClient.post<{ message: string; data: { user: User; token: string; expires_at?: string | null } }>('/auth/login', credentials).then((r) => r.data),
    logout: () => apiClient.post('/auth/logout').then((r) => r.data),
    me: () => apiClient.get<{ data: User }>('/auth/me').then((r) => r.data),
    updatePassword: (payload: { current_password: string; password: string; password_confirmation: string }) =>
        apiClient.put<{ message: string }>('/auth/password', payload).then((r) => r.data),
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

    // Dashboard & Reports
    getDashboardSummary: () => apiClient.get<{ data: Record<string, any> }>('/dashboard/summary').then((r) => r.data),
    getReport: (type: string, params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<any>>(`/reports/${type}`, { params }).then((r) => r.data),
    exportReportCsv: (type: string, params: Record<string, unknown> = {}) =>
        apiClient.get<Blob>(`/reports/${type}/export`, { params, responseType: 'blob' }).then((r) => r.data),

    // Users & Roles (Admin)
    getUsers: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<User>>('/users', { params }).then((r) => r.data),
    createUser: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: User }>('/users', payload).then((r) => r.data),
    updateUser: (id: number, payload: Record<string, unknown>) =>
        apiClient.put<{ data: User }>(`/users/${id}`, payload).then((r) => r.data),
    getRoles: () => apiClient.get<{ data: Role[] }>('/roles').then((r) => r.data),

    // Catalog: Books, Categories, Authors, Publishers
    getBooks: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Book>>('/books', { params }).then((r) => r.data),
    getBook: (id: number) => apiClient.get<{ data: Book }>(`/books/${id}`).then((r) => r.data),
    createBook: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: Book }>('/books', payload).then((r) => r.data),
    updateBook: (id: number, payload: Record<string, unknown>) =>
        apiClient.put<{ data: Book }>(`/books/${id}`, payload).then((r) => r.data),
    archiveBook: (id: number) => apiClient.patch<{ data: Book }>(`/books/${id}/archive`).then((r) => r.data),

    getCategories: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: Category[] }>('/categories', { params }).then((r) => r.data),
    createCategory: (payload: { name: string; description?: string }) =>
        apiClient.post<{ data: Category }>('/categories', payload).then((r) => r.data),
    updateCategory: (id: number, payload: { name?: string; description?: string }) =>
        apiClient.put<{ data: Category }>(`/categories/${id}`, payload).then((r) => r.data),
    deleteCategory: (id: number) => apiClient.delete(`/categories/${id}`).then((r) => r.data),

    getAuthors: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: Author[] }>('/authors', { params }).then((r) => r.data),
    createAuthor: (payload: { name: string; biography?: string }) =>
        apiClient.post<{ data: Author }>('/authors', payload).then((r) => r.data),
    updateAuthor: (id: number, payload: { name?: string; biography?: string }) =>
        apiClient.put<{ data: Author }>(`/authors/${id}`, payload).then((r) => r.data),
    deleteAuthor: (id: number) => apiClient.delete(`/authors/${id}`).then((r) => r.data),

    getPublishers: (params: Record<string, unknown> = {}) =>
        apiClient.get<{ data: Publisher[] }>('/publishers', { params }).then((r) => r.data),
    createPublisher: (payload: { name: string; address?: string; contact_number?: string; email?: string }) =>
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
    createMember: (payload: Record<string, unknown>) =>
        apiClient.post<{ data: Member }>('/members', payload).then((r) => r.data),
    updateMember: (id: number, payload: Record<string, unknown>) =>
        apiClient.patch<{ data: Member }>(`/members/${id}`, payload).then((r) => r.data),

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

    // Fines & Payments
    getFines: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<Fine>>('/fines', { params }).then((r) => r.data),
    getFine: (id: number) => apiClient.get<{ data: Fine }>(`/fines/${id}`).then((r) => r.data),
    assessFine: (payload: { borrowing_id: number | string; amount: string | number; reason: string }) =>
        apiClient.post<{ data: Fine }>('/fines', payload).then((r) => r.data),
    recordFinePayment: (fineId: number, payload: { amount: string | number; method: string; reference_number?: string }) =>
        apiClient.post<{ data: Payment }>(`/fines/${fineId}/payments`, payload).then((r) => r.data),
    voidPayment: (paymentId: number, payload: { void_reason: string }) =>
        apiClient.post<{ data: Payment }>(`/payments/${paymentId}/void`, payload).then((r) => r.data),
    waiveFine: (fineId: number, payload: { waiver_remarks: string }) =>
        apiClient.post<{ data: Fine }>(`/fines/${fineId}/waive`, payload).then((r) => r.data),

    // System Settings & Audit Logs (Admin)
    getSettings: () => apiClient.get<{ data: SystemSettingItem[] }>('/settings').then((r) => r.data),
    updateSettings: (payload: { settings: Array<{ setting_key: string; value: string | number }> }) =>
        apiClient.put<{ data: SystemSettingItem[] }>('/settings', payload).then((r) => r.data),
    getAuditLogs: (params: Record<string, unknown> = {}) =>
        apiClient.get<PaginatedResponse<AuditLog>>('/audit-logs', { params }).then((r) => r.data),
};
