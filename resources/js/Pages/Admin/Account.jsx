import { useForm } from '@inertiajs/react';
import AdminLayout from './AdminLayout';

export default function Account({ user }) {
    const form = useForm({
        email: user.email,
        current_password: '',
        password: '',
        password_confirmation: '',
    });

    function submit(event) {
        event.preventDefault();
        form.put('/admin/account', {
            onSuccess: () => form.reset('current_password', 'password', 'password_confirmation'),
        });
    }

    return (
        <AdminLayout title="Account">
            <div className="admin-page-heading">
                <div>
                    <p className="admin-eyebrow">YOUR ADMIN LOGIN</p>
                    <h1>Account</h1>
                    <p>Update the email address and password you use to sign in.</p>
                </div>
            </div>

            <form className="admin-panel admin-settings-form" onSubmit={submit}>
                <div className="admin-form-section">
                    <p className="admin-eyebrow">EMAIL ADDRESS</p>
                    <h2>Login email</h2>
                    <label className="admin-field">
                        Email address
                        <input
                            autoComplete="email"
                            onChange={(event) => form.setData('email', event.target.value)}
                            required
                            type="email"
                            value={form.data.email}
                        />
                        {form.errors.email && <span className="admin-error">{form.errors.email}</span>}
                    </label>
                </div>

                <div className="admin-form-section">
                    <p className="admin-eyebrow">PASSWORD</p>
                    <h2>Choose a new password</h2>
                    <p className="admin-hint">Leave the new password fields blank to keep your current password.</p>
                    <div className="admin-form-grid">
                        <label className="admin-field">
                            Current password
                            <input
                                autoComplete="current-password"
                                onChange={(event) => form.setData('current_password', event.target.value)}
                                required
                                type="password"
                                value={form.data.current_password}
                            />
                            {form.errors.current_password && <span className="admin-error">{form.errors.current_password}</span>}
                        </label>
                        <label className="admin-field">
                            New password
                            <input
                                autoComplete="new-password"
                                onChange={(event) => form.setData('password', event.target.value)}
                                type="password"
                                value={form.data.password}
                            />
                            {form.errors.password && <span className="admin-error">{form.errors.password}</span>}
                        </label>
                        <label className="admin-field">
                            Confirm new password
                            <input
                                autoComplete="new-password"
                                onChange={(event) => form.setData('password_confirmation', event.target.value)}
                                type="password"
                                value={form.data.password_confirmation}
                            />
                        </label>
                    </div>
                </div>

                <div className="admin-form-actions">
                    <button className="admin-button admin-button--primary" disabled={form.processing} type="submit">
                        {form.processing ? 'Saving…' : 'Save account'}
                    </button>
                </div>
            </form>
        </AdminLayout>
    );
}
