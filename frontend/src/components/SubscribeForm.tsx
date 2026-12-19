import { useState, type FormEvent } from "react";
import { subscribe } from "@/lib/wp-api";

type SubscribeFormProps = {
  subscriptionId: string | number; // REQUIRED
  wrapperClassName?: string;
  inputClassName?: string;
  buttonClassName?: string;
};

export default function SubscribeForm({
  subscriptionId,
  wrapperClassName,
  inputClassName,
  buttonClassName,
}: SubscribeFormProps) {
  const [name, setName] = useState("");
  const [email, setEmail] = useState("");
  const [loading, setLoading] = useState(false);
  const [status, setStatus] = useState<{ ok: boolean; message: string } | null>(null);

  const handleSubscribe = async (e: FormEvent) => {
    e.preventDefault();

    if (!name.trim() || !email.trim()) {
      setStatus({ ok: false, message: "Name and email are required." });
      return;
    }

    setLoading(true);
    setStatus(null);

    const result = await subscribe(subscriptionId, { name: name.trim(), email: email.trim() });

    setStatus(result);
    if (result.ok) {
      setName("");
      setEmail("");
    }
    setLoading(false);
  };

  return (
    <form onSubmit={handleSubscribe} className="flex flex-col gap-2" noValidate>
      <div className={wrapperClassName}>
        <input
          type="text"
          value={name}
          onChange={(e) => setName(e.target.value)}
          placeholder="Enter your name"
          autoComplete="name"
          className={inputClassName}
        />

        <input
          type="email"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          placeholder="Enter your email address"
          autoComplete="email"
          className={inputClassName}
        />

        <button type="submit" disabled={loading} className={buttonClassName}>
          {loading ? "Subscribing..." : "Subscribe"}
        </button>
      </div>

      {status && (
        <p role="status" className={`text-sm ${status.ok ? "text-green-700" : "text-red-600"}`}>
          {status.message}
        </p>
      )}
    </form>
  );
}
