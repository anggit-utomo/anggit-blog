import { Head, useForm } from "@inertiajs/react";
import { useState } from "react";
import { Eye, EyeSlash, LockKey, SignIn } from "@phosphor-icons/react";
import { Button } from "@/components/ui/button";
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from "@/components/ui/card";
import { Field, FieldGroup, FieldLabel } from "@/components/ui/field";
import { Input } from "@/components/ui/input";

export default function SignInPage({ errors = {} }) {
    const [showPassword, setShowPassword] = useState(false);
    const { data, setData, post, processing, errors: formErrors } = useForm({ email: "", password: "" });
    const emailError = formErrors.email;
    const passwordError = formErrors.password;
    const authError = errors.auth;

    return (
        <>
            <Head title="Sign in · Admin" />
            <main className="admin-shell flex min-h-screen items-center justify-center bg-background px-4 py-12">
                <Card className="w-full max-w-md rounded-none border">
                    <CardHeader className="items-center text-center">
                        <div className="mb-2 flex size-12 items-center justify-center rounded-none bg-primary text-primary-foreground">
                            <LockKey aria-hidden="true" />
                        </div>
                        <CardTitle className="text-2xl">Welcome back</CardTitle>
                        <CardDescription>Sign in to manage your blog.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form onSubmit={(event) => { event.preventDefault(); post("/admin/sign-in"); }}>
                            <FieldGroup>
                                <Field data-invalid={Boolean(emailError)}>
                                    <FieldLabel htmlFor="email">Email address</FieldLabel>
                                    <Input id="email" type="email" autoComplete="username" value={data.email}
                                        aria-invalid={Boolean(emailError)}
                                        aria-describedby={emailError ? "email-error" : undefined}
                                        onChange={(event) => setData("email", event.target.value)} required />
                                    {emailError && <p id="email-error" className="text-sm text-destructive">{emailError}</p>}
                                </Field>
                                <Field data-invalid={Boolean(passwordError)}>
                                    <FieldLabel htmlFor="password">Password</FieldLabel>
                                    <div className="relative">
                                        <Input id="password" type={showPassword ? "text" : "password"}
                                            autoComplete="current-password" className="pr-11" value={data.password}
                                            aria-invalid={Boolean(passwordError)}
                                            aria-describedby={passwordError ? "password-error" : undefined}
                                            onChange={(event) => setData("password", event.target.value)} required />
                                        <button type="button" aria-label={showPassword ? "Hide password" : "Show password"}
                                            className="absolute inset-y-0 right-0 flex items-center px-3 text-muted-foreground"
                                            onClick={() => setShowPassword((shown) => !shown)}>
                                            {showPassword
                                                ? <EyeSlash aria-hidden="true" />
                                                : <Eye aria-hidden="true" />}
                                        </button>
                                    </div>
                                    {passwordError && <p id="password-error" className="text-sm text-destructive">{passwordError}</p>}
                                </Field>
                                {authError && <p role="alert" className="text-sm text-destructive">{authError}</p>}
                                <Button className="w-full" type="submit" disabled={processing}>
                                    <SignIn data-icon="inline-start" aria-hidden="true" /> Sign In to Admin
                                </Button>
                            </FieldGroup>
                        </form>
                    </CardContent>
                </Card>
            </main>
        </>
    );
}
