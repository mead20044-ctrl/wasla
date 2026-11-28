import { useState } from 'react'
import './WelcomeCard.css'

const STEPS = [
  {
    title: 'أبناؤك',
    text: 'اضغط على بطاقة أي ابن لعرض واجباته واختباراته وإعلاناته وملفات فصله.',
  },
  {
    title: 'الإشعارات',
    text: 'يصلك إشعار عند نشر أي جديد، ويظهر عدده بجانب «الإشعارات» أعلى الصفحة.',
  },
  {
    title: 'المحادثات',
    text: 'راسل معلم ابنك أو الإدارة بخصوص ابنك من صفحته أو من «المحادثات».',
  },
  {
    title: 'حسابي',
    text: 'غيّر كلمة المرور المؤقتة من «حسابي» بعد أول دخول.',
  },
]

function storageKey(userId) {
  return `wasla_welcome_${userId}`
}

function wasDismissed(userId) {
  try {
    return localStorage.getItem(storageKey(userId)) === '1'
  } catch {
    return false
  }
}

export default function WelcomeCard({ userId }) {
  const [visible, setVisible] = useState(() => !wasDismissed(userId))

  function dismiss() {
    try {
      localStorage.setItem(storageKey(userId), '1')
    } catch {
      /* التخزين غير متاح، نخفي الرسالة لهذه الجلسة فقط */
    }

    setVisible(false)
  }

  if (!visible) {
    return null
  }

  return (
    <section className="welcome-card" aria-label="دليل سريع">
      <h2>أهلًا بك في وصلة</h2>
      <p className="welcome-intro">دليل سريع لأهم ما تحتاجه:</p>

      <ol className="welcome-steps">
        {STEPS.map((step) => (
          <li key={step.title}>
            <strong>{step.title}</strong>
            <span>{step.text}</span>
          </li>
        ))}
      </ol>

      <button type="button" className="welcome-btn" onClick={dismiss}>
        فهمت
      </button>
    </section>
  )
}