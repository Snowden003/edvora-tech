<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>خوش آمدید به ادوورا</title>
</head>
<body style="margin:0;padding:0;background:#f4f7fc;font-family:'Segoe UI',Tahoma,Geneva,Verdana,sans-serif;-webkit-font-smoothing:antialiased;">
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f4f7fc;padding:40px 16px;">
        <tr>
            <td align="center">
                <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;background:#ffffff;border-radius:20px;overflow:hidden;box-shadow:0 12px 40px rgba(13,27,62,0.08);border:1px solid #eef2f6;">
                    <tr>
                        <td style="background:linear-gradient(135deg,#0D0D0D 0%,#132238 50%,#1F8FFF 100%);padding:44px 48px;text-align:center;">
                            <div style="display:inline-block;padding:10px 18px;background:rgba(255,255,255,0.1);border:1px solid rgba(255,255,255,0.15);border-radius:50px;margin-bottom:12px;">
                                <span style="font-size:22px;vertical-align:middle;margin-left:6px;">🎓</span>
                                <span style="color:#ffffff;font-size:1.4rem;font-weight:800;vertical-align:middle;">ادوورا</span>
                            </div>
                            <h2 style="color:#ffffff;font-size:1.35rem;font-weight:700;margin:10px 0 0;">به خانواده ادوورا خوش آمدید!</h2>
                            <p style="color:rgba(255,255,255,0.7);font-size:0.88rem;margin:6px 0 0;">مسیر یادگیری شما از همین‌جا شروع می‌شود</p>
                        </td>
                    </tr>

                    <tr>
                        <td style="padding:44px 48px 36px;">
                            <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:24px;">
                                <tr>
                                    <td width="56" valign="top">
                                        <div style="width:48px;height:48px;background:linear-gradient(135deg,#EBF5FF 0%,#D1E9FF 100%);border-radius:14px;border:1px solid #B8DCFF;text-align:center;line-height:48px;font-size:22px;">
                                            👋
                                        </div>
                                    </td>
                                    <td style="padding-right:14px;" valign="middle">
                                        <p style="margin:0;font-size:0.85rem;color:#6b7280;font-weight:700;">حساب کاربری شما ساخته شد</p>
                                        <h1 style="margin:4px 0 0;font-size:1.35rem;font-weight:800;color:#111827;line-height:1.4;">
                                            سلام <span style="color:#1F8FFF;">{{ $user->name }}</span> عزیز
                                        </h1>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0 0 24px;color:#374151;font-size:0.97rem;line-height:1.9;">
                                ثبت‌نام شما با موفقیت انجام شد. خوشحالیم که برای یادگیری و رشد در کنار ما هستید. از این پس می‌توانید با ایمیل یا نام کاربری خود وارد حساب شوید.
                            </p>

                            <table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 24px;background:#F0F7FF;border:1px solid #D1E9FF;border-radius:16px;">
                                <tr>
                                    <td style="padding:20px 24px;text-align:center;">
                                        <p style="margin:0 0 8px;font-size:0.8rem;color:#64748b;font-weight:700;">نام کاربری شما</p>
                                        <div style="display:inline-block;background:#ffffff;border:2px dashed #8FC5F7;border-radius:12px;padding:12px 26px;">
                                            <span style="font-size:1.35rem;font-weight:900;color:#0C8DE9;font-family:'Courier New',monospace;direction:ltr;display:inline-block;" dir="ltr">{{ '@'.$user->username }}</span>
                                        </div>
                                        <p style="margin:10px 0 0;font-size:0.82rem;color:#64748b;">
                                            ایمیل حساب: <span style="direction:ltr;display:inline-block;font-weight:700;color:#334155;" dir="ltr">{{ $user->email }}</span>
                                        </p>
                                    </td>
                                </tr>
                            </table>

                            <table width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 28px;">
                                <tr>
                                    <td align="center">
                                        <a href="{{ route('login') }}" style="display:inline-block;background:linear-gradient(135deg,#1F8FFF 0%,#0066FF 100%);color:#ffffff;text-decoration:none;font-size:1rem;font-weight:700;padding:15px 36px;border-radius:12px;box-shadow:0 8px 24px rgba(31,143,255,0.3);">
                                            ورود به حساب کاربری
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;">
                                <tr>
                                    <td style="padding:14px 18px;color:#475569;font-size:0.88rem;line-height:1.8;">
                                        💡 نام کاربری شما در ورود به حساب و پروفایل‌تان استفاده می‌شود. اگر هنوز ایمیل خود را تایید نکرده‌اید، کد تایید ارسال‌شده را وارد کنید.
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    <tr>
                        <td style="background:#f8fafc;padding:24px 48px;border-top:1px solid #edf2f7;text-align:center;">
                            <p style="margin:0 0 6px;font-size:0.82rem;color:#64748b;">
                                این ایمیل به <strong style="color:#334155;direction:ltr;display:inline-block;" dir="ltr">{{ $user->email }}</strong> ارسال شده است.
                            </p>
                            <p style="margin:0;font-size:0.78rem;color:#94a3b8;">
                                Edvora Tech &bull; پلتفرم آموزش آنلاین
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
