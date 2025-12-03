@extends('layouts.app')
@section('title', 'إعدادات النظام')

@push('head')
<style>
  /* إضافات خاصة بصفحة الإعدادات */
  .settings-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
    gap: 1.5rem;
    margin-bottom: 2rem;
  }

  .settings-item {
    background: white;
    border-radius: 12px;
    padding: 2rem;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.08);
    border: 1px solid #e5e7eb;
    transition: all 0.3s ease;
    position: relative;
    overflow: hidden;
  }

  .settings-item:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.16);
  }

  .settings-item::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 4px;
    height: 100%;
    background: #d4af37;
  }

  .settings-icon-wrapper {
    width: 64px;
    height: 64px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.75rem;
    margin-bottom: 1rem;
    color: white;
  }

  .settings-item h3 {
    font-size: 1.25rem;
    font-weight: 700;
    color: #111827;
    margin: 0 0 0.5rem 0;
  }

  .settings-item p {
    color: #6b7280;
    margin: 0 0 1.5rem 0;
    line-height: 1.6;
  }

  .settings-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.75rem 1.5rem;
    background: #041F28;
    color: white;
    text-decoration: none;
    border-radius: 8px;
    font-weight: 500;
    transition: all 0.3s ease;
    border: none;
    cursor: pointer;
  }

  .settings-btn:hover {
    background: #021419;
    color: white;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
  }

  /* ألوان الأيقونات */
  .bg-blue { background: #3b82f6; }
  .bg-green { background: #10b981; }
  .bg-purple { background: #8B5CF6; }
  .bg-orange { background: #f59e0b; }
  .bg-red { background: #ef4444; }
  .bg-dark { background: #374151; }
  .bg-teal { background: #14B8A6; }
  .bg-indigo { background: #6366F1; }

  .page-header {
    background: linear-gradient(135deg, #041F28, #0A3A4A);
    color: white;
    padding: 2rem;
    border-radius: 12px;
    margin-bottom: 1.5rem;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.12);
  }

  .search-wrapper {
    max-width: 300px;
  }

  .search-input {
    border: 1px solid rgba(255, 255, 255, 0.2);
    background: rgba(255, 255, 255, 0.1);
    color: white;
    border-radius: 8px 0 0 8px;
  }

  .search-input::placeholder {
    color: rgba(255, 255, 255, 0.7);
  }

  .btn-search {
    background: #d4af37;
    border: 1px solid #d4af37;
    color: #041F28;
    border-radius: 0 8px 8px 0;
  }

  .btn-search:hover {
    background: #b8941f;
    border-color: #b8941f;
    color: #041F28;
  }

  .page-title {
    font-size: 1.875rem;
    font-weight: 700;
    margin: 0;
    display: flex;
    align-items: center;
    gap: 0.75rem;
  }

  .page-subtitle {
    font-size: 1.125rem;
    opacity: 0.9;
    margin: 0.5rem 0 0 0;
  }

  .text-gold { color: #d4af37; }

  @media (max-width: 768px) {
    .settings-grid {
      grid-template-columns: 1fr;
    }

    .settings-item {
      padding: 1.5rem;
    }

    .settings-icon-wrapper {
      width: 56px;
      height: 56px;
      font-size: 1.5rem;
    }

    .search-wrapper {
      margin-top: 1rem;
      max-width: 100%;
    }
  }

  /* Animation */
  .settings-item {
    animation: fadeInUp 0.5s ease forwards;
    opacity: 0;
  }

  @keyframes fadeInUp {
    from {
      opacity: 0;
      transform: translateY(20px);
    }
    to {
      opacity: 1;
      transform: translateY(0);
    }
  }

  .settings-item:nth-child(1) { animation-delay: 0.1s; }
  .settings-item:nth-child(2) { animation-delay: 0.2s; }
  .settings-item:nth-child(3) { animation-delay: 0.3s; }
  .settings-item:nth-child(4) { animation-delay: 0.4s; }
  .settings-item:nth-child(5) { animation-delay: 0.5s; }
  .settings-item:nth-child(6) { animation-delay: 0.6s; }
  .settings-item:nth-child(7) { animation-delay: 0.7s; }
  .settings-item:nth-child(8) { animation-delay: 0.8s; }
</style>
@endpush

@section('content')
    @include('settings.index')
@endsection