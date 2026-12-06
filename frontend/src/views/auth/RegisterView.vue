<script setup lang="ts">
import { reactive, ref } from 'vue';
import { libraryApi } from '@/services/api/library.api';
import { useToastStore } from '@/stores/toast.store';

const toastStore = useToastStore();

const form = reactive({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
  password_confirmation: '',
  student_id: '',
  contact_number: '',
  address: '',
  course: '',
  year_level: '',
});

const submitting = ref(false);
const submitted = ref(false);
const resending = ref(false);
const errorMessage = ref('');
const fieldErrors = ref<Record<string, string[]>>({});
const registeredMemberNumber = ref('');

async function handleSubmit() {
  errorMessage.value = '';
  fieldErrors.value = {};
  submitting.value = true;

  try {
    const res = await libraryApi.publicRegister({
      ...form,
      student_id: form.student_id || null,
      course: form.course || null,
      year_level: form.year_level || null,
    });
    registeredMemberNumber.value = res.data?.member_number || '';
    submitted.value = true;
    toastStore.success('Membership application submitted! Please check your email to verify your address.');
  } catch (err: any) {
    errorMessage.value = err.message || 'Unable to submit registration.';
    fieldErrors.value = err.validationErrors || {};
  } finally {
    submitting.value = false;
  }
}

async function handleResend() {
  if (!form.email) return;
  resending.value = true;
  try {
    const res = await libraryApi.resendVerification({ email: form.email });
    toastStore.success(res.message || 'Verification email resent.');
  } catch (err: any) {
    toastStore.error(err.message || 'Unable to resend verification email.');
  } finally {
    resending.value = false;
  }
}
</script>

<template>
  <div class="min-h-screen bg-[#F4F6FA] py-10 px-4 sm:px-6 flex items-center justify-center">
    <div class="w-full max-w-2xl rounded-2xl bg-white border border-slate-200 shadow-lg overflow-hidden">
      <div class="bg-[#111C33] text-white px-6 sm:px-8 py-6 border-b-2 border-b-[#991B1B]">
        <div class="flex items-center justify-between gap-4">
          <div>
            <div class="text-xs font-bold uppercase tracking-widest text-rose-300">LibraCore Membership</div>
            <h1 class="text-2xl font-extrabold mt-1">Apply for Library Membership</h1>
          </div>
          <RouterLink to="/" class="text-xs font-semibold text-slate-300 hover:text-white">
            &larr; Public Catalog
          </RouterLink>
        </div>
        <p class="text-xs text-slate-300 mt-2">
          After submitting this form, verify your email address. A librarian will then review and activate your account.
        </p>
      </div>

      <div class="p-6 sm:p-8">
        <!-- Post-Submission Confirmation -->
        <div v-if="submitted" class="space-y-4">
          <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-5 text-emerald-900 space-y-2" role="status">
            <h2 class="text-base font-bold">Application Submitted Successfully!</h2>
            <p class="text-xs leading-relaxed">
              Your provisional member number is
              <strong class="font-mono">{{ registeredMemberNumber || 'assigned upon approval' }}</strong>.
              We sent a verification link to <strong>{{ form.email }}</strong>.
            </p>
            <ol class="list-decimal list-inside text-xs space-y-1 text-emerald-800 pt-1">
              <li>Click the verification link sent to your email address.</li>
              <li>Wait for a librarian or administrator to approve your membership.</li>
              <li>Sign in with your email and password once approved.</li>
            </ol>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
            <button
              type="button"
              :disabled="resending"
              class="rounded-lg border border-slate-300 hover:bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700 disabled:opacity-50 cursor-pointer"
              @click="handleResend"
            >
              {{ resending ? 'Resending...' : 'Resend Verification Email' }}
            </button>
            <div class="flex items-center gap-3">
              <RouterLink to="/catalog" class="text-xs font-semibold text-slate-600 hover:underline">
                Browse Public Catalog
              </RouterLink>
              <RouterLink
                to="/login"
                class="rounded-lg bg-[#991B1B] hover:bg-[#7F1D1D] text-white px-4 py-2 text-xs font-semibold"
              >
                Go to Sign In
              </RouterLink>
            </div>
          </div>
        </div>

        <!-- Application Form -->
        <form v-else class="space-y-4" @submit.prevent="handleSubmit">
          <div
            v-if="errorMessage"
            class="rounded-xl bg-rose-50 border border-rose-200 px-4 py-3 text-xs font-semibold text-rose-700"
            role="alert"
          >
            {{ errorMessage }}
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="reg-first-name" class="block text-xs font-semibold text-slate-700 mb-1">First Name *</label>
              <input
                id="reg-first-name"
                v-model="form.first_name"
                type="text"
                required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.first_name" class="text-xs text-rose-600 mt-1">{{ fieldErrors.first_name[0] }}</p>
            </div>
            <div>
              <label for="reg-last-name" class="block text-xs font-semibold text-slate-700 mb-1">Last Name *</label>
              <input
                id="reg-last-name"
                v-model="form.last_name"
                type="text"
                required
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.last_name" class="text-xs text-rose-600 mt-1">{{ fieldErrors.last_name[0] }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="reg-email" class="block text-xs font-semibold text-slate-700 mb-1">Email Address *</label>
              <input
                id="reg-email"
                v-model="form.email"
                type="email"
                required
                autocomplete="email"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.email" class="text-xs text-rose-600 mt-1">{{ fieldErrors.email[0] }}</p>
            </div>
            <div>
              <label for="reg-contact" class="block text-xs font-semibold text-slate-700 mb-1">Contact Number *</label>
              <input
                id="reg-contact"
                v-model="form.contact_number"
                type="text"
                required
                placeholder="+63 9XX XXX XXXX"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.contact_number" class="text-xs text-rose-600 mt-1">{{ fieldErrors.contact_number[0] }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
              <label for="reg-password" class="block text-xs font-semibold text-slate-700 mb-1">Password (min 8 chars) *</label>
              <input
                id="reg-password"
                v-model="form.password"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.password" class="text-xs text-rose-600 mt-1">{{ fieldErrors.password[0] }}</p>
            </div>
            <div>
              <label for="reg-password-confirm" class="block text-xs font-semibold text-slate-700 mb-1">Confirm Password *</label>
              <input
                id="reg-password-confirm"
                v-model="form.password_confirmation"
                type="password"
                required
                minlength="8"
                autocomplete="new-password"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div>
              <label for="reg-student-id" class="block text-xs font-semibold text-slate-700 mb-1">Student / Faculty ID</label>
              <input
                id="reg-student-id"
                v-model="form.student_id"
                type="text"
                placeholder="Optional"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
              <p v-if="fieldErrors.student_id" class="text-xs text-rose-600 mt-1">{{ fieldErrors.student_id[0] }}</p>
            </div>
            <div>
              <label for="reg-course" class="block text-xs font-semibold text-slate-700 mb-1">Program / Course</label>
              <input
                id="reg-course"
                v-model="form.course"
                type="text"
                placeholder="e.g. BS Computer Science"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
            <div>
              <label for="reg-year" class="block text-xs font-semibold text-slate-700 mb-1">Year Level</label>
              <input
                id="reg-year"
                v-model="form.year_level"
                type="text"
                placeholder="e.g. 2nd Year"
                class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
              />
            </div>
          </div>

          <div>
            <label for="reg-address" class="block text-xs font-semibold text-slate-700 mb-1">Residential Address *</label>
            <textarea
              id="reg-address"
              v-model="form.address"
              rows="2"
              required
              class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm"
            />
            <p v-if="fieldErrors.address" class="text-xs text-rose-600 mt-1">{{ fieldErrors.address[0] }}</p>
          </div>

          <div class="pt-2 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-xs text-slate-600">
              Already have an account?
              <RouterLink to="/login" class="font-semibold text-[#991B1B] hover:underline">Sign In</RouterLink>
            </div>
            <button
              type="submit"
              :disabled="submitting"
              class="rounded-xl bg-gradient-to-r from-[#991B1B] to-[#7F1D1D] hover:from-[#7F1D1D] hover:to-[#631515] text-white px-6 py-2.5 text-sm font-semibold shadow-sm disabled:opacity-50 cursor-pointer"
            >
              {{ submitting ? 'Submitting Application...' : 'Submit Membership Application' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>
