@extends('layouts.app')

@section('title', 'سندات التحويل بين الحسابات')

@push('head')
<style>
    /* CSS Variables */
    :root {
        --primary-color: #041F28;
        --gold-color: #d4af37;
        --white-color: #ffffff;
        --gray-light: #f8f9fa;
        --success-color: #059669;
        --danger-color: #dc2626;
        --warning-color: #f59e0b;
        --text-dark: #1f2937;
        --text-light: #6b7280;
        --border-color: #e5e7eb;
        --shadow-sm: 0 1px 2px 0 rgba(0, 0, 0, 0.05);
        --shadow-md: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        --shadow-lg: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
        --shadow-xl: 0 20px 25px -5px rgba(0, 0, 0, 0.1);
        --transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Header Styles */
    .page-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
        color: var(--white-color);
        padding: 2.5rem;
        border-radius: 20px;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-xl);
        position: relative;
        overflow: hidden;
        animation: slideInDown 0.6s ease-out;
    }

    @keyframes slideInDown {
        from {
            opacity: 0;
            transform: translateY(-30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .page-header::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle at 30% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 70%);
    }

    .page-header h1 {
        margin: 0;
        font-size: 2.2rem;
        font-weight: 700;
        position: relative;
        z-index: 1;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    .page-header h1 i {
        color: var(--gold-color);
        font-size: 2.5rem;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.1); }
    }

    .page-header .subtitle {
        margin-top: 0.75rem;
        opacity: 0.9;
        font-size: 1.1rem;
        position: relative;
        z-index: 1;
    }

    /* Statistics Cards */
    .stats-container {
        margin-bottom: 2rem;
    }

    .stat-card {
        background: var(--white-color);
        border-radius: 16px;
        padding: 1.75rem;
        box-shadow: var(--shadow-md);
        transition: var(--transition);
        position: relative;
        overflow: hidden;
        animation: slideInUp 0.5s ease-out;
        border: 2px solid transparent;
    }

    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    .stat-card::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 4px;
        height: 100%;
        transition: width 0.3s ease;
    }

    .stat-card:hover {
        transform: translateY(-5px);
        box-shadow: var(--shadow-xl);
    }

    .stat-card:hover::before {
        width: 8px;
    }

    .stat-card.total { 
        border-top: 4px solid var(--primary-color);
    }
    .stat-card.total::before { background: var(--primary-color); }
    
    .stat-card.posted { 
        border-top: 4px solid var(--gold-color);
    }
    .stat-card.posted::before { background: var(--gold-color); }
    
    .stat-card.draft { 
        border-top: 4px solid var(--warning-color);
    }
    .stat-card.draft::before { background: var(--warning-color); }
    
    .stat-card.today { 
        border-top: 4px solid #6366f1;
    }
    .stat-card.today::before { background: #6366f1; }

    .stat-icon {
        width: 56px;
        height: 56px;
        border-radius: 14px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.75rem;
        color: var(--white-color);
        margin-bottom: 1.25rem;
        box-shadow: var(--shadow-md);
    }

    .stat-card.total .stat-icon { 
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
    }
    .stat-card.posted .stat-icon { 
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
    }
    .stat-card.draft .stat-icon { 
        background: linear-gradient(135deg, var(--warning-color) 0%, #f59e0b 100%);
    }
    .stat-card.today .stat-icon { 
        background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    }

    .stat-value {
        font-size: 2.25rem;
        font-weight: 700;
        color: var(--text-dark);
        margin-bottom: 0.5rem;
        font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
        font-variant-numeric: lining-nums tabular-nums !important;
    }

    .stat-label {
        color: #000000;
        font-weight: 600;
        font-size: 0.9rem;
    }

    /* Filters and Controls */
    .controls-section {
        background: var(--white-color);
        border-radius: 16px;
        padding: 2rem;
        margin-bottom: 2rem;
        box-shadow: var(--shadow-md);
        animation: slideInUp 0.6s ease-out;
    }

    .filter-row {
        display: flex;
        gap: 1.5rem;
        align-items: end;
        flex-wrap: wrap;
    }

    .filter-group {
        flex: 1;
        min-width: 200px;
    }

    .filter-label {
        display: block;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .filter-control {
        width: 100%;
        padding: 0.875rem 1rem;
        border: 2px solid var(--border-color);
        border-radius: 10px;
        font-size: 0.9rem;
        transition: var(--transition);
        background: var(--white-color);
    }

    .filter-control:focus {
        outline: none;
        border-color: var(--gold-color);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .btn-filter {
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
        color: var(--primary-color);
        border: none;
        padding: 0.875rem 1.75rem;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        box-shadow: var(--shadow-md);
        position: relative;
        overflow: hidden;
    }

    .btn-filter::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }

    .btn-filter:active::before {
        width: 300px;
        height: 300px;
    }

    .btn-filter:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3);
    }

    .btn-reset {
        background: var(--text-light);
        color: var(--white-color);
        border: none;
        padding: 0.875rem 1.75rem;
        border-radius: 10px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
    }

    .btn-reset:hover {
        background: #4b5563;
        transform: translateY(-2px);
    }

    /* Form Container Styles */
    .form-container {
        background: var(--white-color);
        border-radius: 20px;
        box-shadow: var(--shadow-xl);
        overflow: hidden;
        margin-bottom: 2rem;
        border: 2px solid var(--gold-color);
        animation: slideInUp 0.7s ease-out;
    }

    .form-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
        color: var(--white-color);
        padding: 1.75rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .form-title {
        font-size: 1.4rem;
        font-weight: 600;
        margin: 0;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-close {
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: var(--white-color);
        font-size: 1.5rem;
        cursor: pointer;
        padding: 0.5rem;
        border-radius: 8px;
        transition: var(--transition);
        width: 40px;
        height: 40px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .form-close:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: rotate(90deg);
    }

    .form-section {
        padding: 1.75rem;
        border-bottom: 1px solid var(--border-color);
    }

    .form-section:last-child {
        border-bottom: none;
    }

    .form-section-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 1.25rem;
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-section-title i {
        color: var(--gold-color);
        font-size: 1.25rem;
    }

    .form-group {
        margin-bottom: 1.25rem;
    }

    .form-label {
        display: block;
        font-weight: 600;
        color: var(--text-dark);
        margin-bottom: 0.5rem;
        font-size: 0.9rem;
    }

    .form-control {
        width: 100%;
        padding: 0.75rem 1rem;
        border: 2px solid var(--border-color);
        border-radius: 10px;
        font-size: 0.9rem;
        transition: var(--transition);
        background: var(--white-color);
    }

    .form-control:focus {
        outline: none;
        border-color: var(--gold-color);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .form-control.is-invalid {
        border-color: var(--danger-color);
    }

    .invalid-feedback {
        color: var(--danger-color);
        font-size: 0.875rem;
        margin-top: 0.25rem;
    }

    .voucher-number-display {
        background: linear-gradient(135deg, var(--gray-light) 0%, #e5e7eb 100%);
        padding: 1rem;
        border-radius: 10px;
        text-align: center;
        font-family: 'Courier New', monospace;
        font-size: 1.1rem;
        font-weight: 700;
        color: var(--text-dark);
        border: 2px dashed var(--border-color);
    }

    .search-container {
        position: relative;
    }

    .search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: var(--white-color);
        border: 2px solid var(--border-color);
        border-top: none;
        border-radius: 0 0 10px 10px;
        max-height: 200px;
        overflow-y: auto;
        z-index: 1000;
        display: none;
        box-shadow: var(--shadow-lg);
    }

    .search-result-item {
        padding: 0.875rem 1rem;
        cursor: pointer;
        border-bottom: 1px solid var(--border-color);
        transition: var(--transition);
    }

    .search-result-item:hover {
        background: var(--gray-light);
    }

    .search-result-item:last-child {
        border-bottom: none;
    }

    .search-result-name {
        font-weight: 600;
        color: var(--text-dark);
    }

    .search-result-type {
        font-size: 0.875rem;
        color: var(--text-light);
    }

    .form-check {
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .form-check-input {
        width: 1.25rem;
        height: 1.25rem;
        border: 2px solid var(--border-color);
        border-radius: 6px;
        cursor: pointer;
    }

    .form-check-input:checked {
        background-color: var(--success-color);
        border-color: var(--success-color);
    }

    .form-check-label {
        cursor: pointer;
        color: var(--text-dark);
        font-weight: 500;
    }

    .required {
        color: var(--danger-color);
    }

    /* Form Buttons */
    .btn-primary {
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
        border: none;
        color: var(--primary-color);
        padding: 0.75rem 1.5rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: var(--transition);
        cursor: pointer;
        box-shadow: var(--shadow-md);
    }

    .btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3);
    }

    .btn-secondary {
        background: var(--text-light);
        border: none;
        color: var(--white-color);
        padding: 0.75rem 1.5rem;
        border-radius: 10px;
        font-weight: 600;
        font-size: 0.9rem;
        transition: var(--transition);
    }

    .btn-secondary:hover {
        background: #4b5563;
        transform: translateY(-2px);
    }

    /* Table Styles */
    .table-container {
        background: var(--white-color);
        border-radius: 16px;
        overflow: hidden;
        box-shadow: var(--shadow-md);
        animation: slideInUp 0.8s ease-out;
    }

    .table-header {
        background: linear-gradient(135deg, var(--gray-light) 0%, #e5e7eb 100%);
        padding: 1.5rem;
        border-bottom: 2px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .table-title {
        font-size: 1.25rem;
        font-weight: 600;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 0.75rem;
    }

    .btn-create {
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
        color: var(--primary-color);
        border: none;
        padding: 0.875rem 1.75rem;
        border-radius: 10px;
        font-weight: 600;
        text-decoration: none;
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        transition: var(--transition);
        box-shadow: var(--shadow-md);
    }

    .btn-create:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3);
        color: var(--primary-color);
        text-decoration: none;
    }

    .data-table {
        width: 100%;
        border-collapse: collapse;
    }

    .data-table th {
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
        padding: 1rem;
        text-align: right;
        font-weight: 600;
        color: var(--white-color);
        border-bottom: 2px solid var(--border-color);
        font-size: 0.875rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }

    .data-table td {
        padding: 1rem;
        border-bottom: 1px solid var(--border-color);
        color: var(--text-dark);
        font-size: 0.95rem;
    }

    .data-table tr:hover {
        background: var(--gray-light);
        transform: scale(1.01);
        transition: var(--transition);
    }

    .voucher-number {
        font-family: 'Courier New', monospace;
        font-weight: 700;
        color: var(--text-dark);
        font-size: 0.9rem;
    }

    .amount {
        font-family: 'Inter', 'Segoe UI', 'Arial', sans-serif !important;
        font-variant-numeric: lining-nums tabular-nums !important;
        font-weight: 700;
        color: var(--success-color);
        text-align: left;
        direction: ltr;
    }

    .status-badge {
        padding: 0.375rem 0.875rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
    }

    .status-posted {
        background: rgba(5, 150, 105, 0.1);
        color: var(--success-color);
    }

    .status-draft {
        background: rgba(245, 158, 11, 0.1);
        color: var(--warning-color);
    }

    .action-btn {
        padding: 0.5rem;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: var(--transition);
        margin: 0 0.25rem;
        width: 36px;
        height: 36px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .btn-view {
        background: rgba(212, 175, 55, 0.1);
        color: var(--gold-color);
    }

    .btn-view:hover {
        background: var(--gold-color);
        color: var(--white-color);
        transform: rotate(15deg);
    }

    .btn-post {
        background: rgba(4, 31, 40, 0.1);
        color: var(--primary-color);
    }

    .btn-post:hover {
        background: var(--primary-color);
        color: var(--white-color);
        transform: scale(1.1);
    }

    .btn-delete {
        background: rgba(220, 38, 38, 0.1);
        color: var(--danger-color);
    }

    .btn-delete:hover {
        background: var(--danger-color);
        color: var(--white-color);
        transform: scale(1.1);
    }

    /* Loading and Empty States */
    .loading-state {
        text-align: center;
        padding: 3rem;
        color: var(--text-light);
    }

    .empty-state {
        text-align: center;
        padding: 3rem;
        color: var(--text-light);
    }

    .empty-state i {
        font-size: 4rem;
        color: var(--border-color);
        margin-bottom: 1rem;
    }

    /* Pagination */
    .pagination-container {
        padding: 1.5rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .pagination-info {
        color: var(--text-light);
        font-size: 0.875rem;
    }

    .pagination-controls {
        display: flex;
        gap: 0.5rem;
    }

    .page-btn {
        padding: 0.5rem 0.75rem;
        border: 2px solid var(--border-color);
        background: var(--white-color);
        color: var(--text-dark);
        border-radius: 8px;
        cursor: pointer;
        transition: var(--transition);
        font-size: 0.875rem;
    }

    .page-btn:hover {
        background: var(--gray-light);
    }

    .page-btn.active {
        background: var(--gold-color);
        color: var(--primary-color);
        border-color: var(--gold-color);
    }

    .page-btn:disabled {
        opacity: 0.5;
        cursor: not-allowed;
    }

    /* Toast Notifications */
    .toast-container {
        position: fixed;
        top: 20px;
        left: 20px;
        z-index: 9999;
    }

    .toast {
        background: var(--white-color);
        border-radius: 12px;
        box-shadow: var(--shadow-xl);
        padding: 1rem 1.5rem;
        margin-bottom: 0.75rem;
        min-width: 300px;
        border-left: 4px solid;
        animation: slideInRight 0.3s ease;
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    @keyframes slideInRight {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    .toast.success { border-left-color: var(--success-color); }
    .toast.error { border-left-color: var(--danger-color); }
    .toast.warning { border-left-color: var(--warning-color); }

    /* Enhanced Modal Styles */
    .modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.6);
        backdrop-filter: blur(8px);
        z-index: 1000;
        display: none;
        align-items: center;
        justify-content: center;
        padding: 2rem;
    }

    .modal-overlay.active {
        display: flex;
        animation: fadeIn 0.3s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal-content {
        background: var(--white-color);
        border-radius: 24px;
        max-width: 800px;
        width: 100%;
        max-height: 90vh;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
        animation: slideUp 0.5s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        display: flex;
        flex-direction: column;
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(100px) scale(0.9);
        }
        to {
            opacity: 1;
            transform: translateY(0) scale(1);
        }
    }

    .modal-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
        color: var(--white-color);
        padding: 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        position: relative;
        overflow: hidden;
    }

    .modal-header::before {
        content: '';
        position: absolute;
        top: 0;
        right: 0;
        width: 100%;
        height: 100%;
        background: radial-gradient(circle at 70% 30%, rgba(255, 255, 255, 0.1) 0%, transparent 50%);
    }

    .modal-title {
        font-size: 1.5rem;
        font-weight: 700;
        color: var(--white-color);
        display: flex;
        align-items: center;
        gap: 1rem;
        position: relative;
        z-index: 1;
    }

    .modal-title i {
        font-size: 1.75rem;
        color: var(--gold-color);
    }

    .modal-close {
        background: rgba(255, 255, 255, 0.15);
        border: none;
        font-size: 1.5rem;
        color: var(--white-color);
        cursor: pointer;
        padding: 0.75rem;
        border-radius: 12px;
        transition: var(--transition);
        width: 44px;
        height: 44px;
        display: flex;
        align-items: center;
        justify-content: center;
        position: relative;
        z-index: 1;
    }

    .modal-close:hover {
        background: rgba(255, 255, 255, 0.25);
        transform: rotate(90deg) scale(1.1);
    }

    .modal-body {
        padding: 0;
        overflow-y: auto;
        flex: 1;
    }

    /* Modal Card Sections */
    .modal-card {
        background: var(--white-color);
        border-radius: 0;
        padding: 2rem;
        border-bottom: 1px solid var(--border-color);
        transition: var(--transition);
    }

    .modal-card:last-child {
        border-bottom: none;
    }

    .modal-card:hover {
        background: var(--gray-light);
    }

    .modal-card-header {
        display: flex;
        align-items: center;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .modal-card-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        color: var(--white-color);
        box-shadow: var(--shadow-md);
    }

    .modal-card-icon.info {
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
    }

    .modal-card-icon.transfer {
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
    }

    .modal-card-icon.settings {
        background: linear-gradient(135deg, var(--success-color) 0%, #047857 100%);
    }

    .modal-card-title {
        font-size: 1.1rem;
        font-weight: 600;
        color: var(--text-dark);
        margin: 0;
    }

    .modal-card-subtitle {
        font-size: 0.875rem;
        color: var(--text-light);
        margin: 0.25rem 0 0 0;
    }

    /* Modal Form Grid */
    .modal-form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .modal-form-group {
        display: flex;
        flex-direction: column;
        gap: 0.5rem;
    }

    .modal-form-label {
        font-size: 0.9rem;
        font-weight: 600;
        color: var(--text-dark);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .modal-form-label i {
        color: var(--gold-color);
        font-size: 0.875rem;
    }

    .modal-form-control {
        padding: 0.875rem 1rem;
        border: 2px solid var(--border-color);
        border-radius: 12px;
        font-size: 0.95rem;
        transition: var(--transition);
        background: var(--white-color);
    }

    .modal-form-control:focus {
        outline: none;
        border-color: var(--gold-color);
        box-shadow: 0 0 0 3px rgba(212, 175, 55, 0.1);
    }

    .modal-form-control.is-invalid {
        border-color: var(--danger-color);
        background: rgba(220, 38, 38, 0.05);
    }

    .modal-invalid-feedback {
        color: var(--danger-color);
        font-size: 0.8rem;
        margin-top: 0.25rem;
        display: flex;
        align-items: center;
        gap: 0.25rem;
    }

    .modal-invalid-feedback i {
        font-size: 0.75rem;
    }

    /* Error message styling for form fields */
    .form-group .invalid-feedback {
        color: var(--danger-color);
        font-size: 0.8rem;
        margin-top: 0.25rem;
        display: none;
        animation: slideDown 0.3s ease-out;
    }

    .form-group .form-control.is-invalid {
        border-color: var(--danger-color);
        background: rgba(220, 38, 38, 0.05);
    }

    .form-group .form-control.is-invalid:focus {
        border-color: var(--danger-color);
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.1);
    }

    .form-group .form-control.is-invalid ~ .invalid-feedback {
        display: block;
    }

    @keyframes slideDown {
        from {
            opacity: 0;
            transform: translateY(-5px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Special Form Elements */
    .modal-voucher-display {
        background: linear-gradient(135deg, var(--gray-light) 0%, #e5e7eb 100%);
        padding: 1.25rem;
        border-radius: 12px;
        text-align: center;
        font-family: 'Courier New', monospace;
        font-size: 1.125rem;
        font-weight: 700;
        color: var(--text-dark);
        border: 2px dashed var(--gold-color);
        position: relative;
        overflow: hidden;
    }

    .modal-voucher-display::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: linear-gradient(45deg, transparent, rgba(212, 175, 55, 0.1), transparent);
        animation: shimmer 2s infinite;
    }

    @keyframes shimmer {
        0% { transform: translateX(-100%) translateY(-100%) rotate(45deg); }
        100% { transform: translateX(100%) translateY(100%) rotate(45deg); }
    }

    .modal-search-container {
        position: relative;
    }

    .modal-search-results {
        position: absolute;
        top: 100%;
        left: 0;
        right: 0;
        background: var(--white-color);
        border: 2px solid var(--border-color);
        border-top: none;
        border-radius: 0 0 12px 12px;
        max-height: 240px;
        overflow-y: auto;
        z-index: 1001;
        display: none;
        box-shadow: var(--shadow-lg);
    }

    .modal-search-result-item {
        padding: 1rem;
        cursor: pointer;
        border-bottom: 1px solid var(--border-color);
        transition: var(--transition);
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-search-result-item:hover {
        background: var(--gray-light);
        padding-right: 1.25rem;
    }

    .modal-search-result-item:last-child {
        border-bottom: none;
    }

    .modal-search-result-info {
        flex: 1;
    }

    .modal-search-result-name {
        font-weight: 600;
        color: var(--text-dark);
        font-size: 0.95rem;
    }

    .modal-search-result-type {
        font-size: 0.8rem;
        color: var(--text-light);
        margin-top: 0.25rem;
    }

    .modal-search-result-badge {
        background: var(--gold-color);
        color: var(--primary-color);
        padding: 0.25rem 0.75rem;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
    }

    /* Modal Checkbox */
    .modal-checkbox-group {
        display: flex;
        align-items: center;
        gap: 0.75rem;
        padding: 1rem;
        background: var(--gray-light);
        border-radius: 12px;
        border: 2px solid transparent;
        transition: var(--transition);
        cursor: pointer;
    }

    .modal-checkbox-group:hover {
        border-color: var(--gold-color);
        background: rgba(212, 175, 55, 0.05);
    }

    .modal-checkbox-input {
        width: 1.5rem;
        height: 1.5rem;
        border: 2px solid var(--border-color);
        border-radius: 6px;
        cursor: pointer;
        accent-color: var(--success-color);
    }

    .modal-checkbox-label {
        cursor: pointer;
        color: var(--text-dark);
        font-weight: 500;
        font-size: 0.95rem;
        flex: 1;
    }

    /* Modal Footer */
    .modal-footer {
        background: var(--gray-light);
        padding: 1.5rem 2rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 1rem;
    }

    .modal-footer-left {
        display: flex;
        gap: 1rem;
    }

    .modal-footer-right {
        display: flex;
        gap: 1rem;
    }

    .modal-btn {
        padding: 0.875rem 1.75rem;
        border: none;
        border-radius: 12px;
        font-weight: 600;
        font-size: 0.95rem;
        cursor: pointer;
        transition: var(--transition);
        display: inline-flex;
        align-items: center;
        gap: 0.75rem;
        position: relative;
        overflow: hidden;
    }

    .modal-btn::before {
        content: '';
        position: absolute;
        top: 50%;
        left: 50%;
        width: 0;
        height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.3);
        transform: translate(-50%, -50%);
        transition: width 0.6s, height 0.6s;
    }

    .modal-btn:active::before {
        width: 300px;
        height: 300px;
    }

    .modal-btn-primary {
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
        color: var(--primary-color);
        box-shadow: var(--shadow-md);
    }

    .modal-btn-primary:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3);
    }

    .modal-btn-secondary {
        background: var(--white-color);
        color: var(--text-dark);
        border: 2px solid var(--border-color);
    }

    .modal-btn-secondary:hover {
        background: var(--gray-light);
        border-color: var(--text-light);
        transform: translateY(-2px);
    }

    .modal-btn-danger {
        background: var(--danger-color);
        color: var(--white-color);
        box-shadow: var(--shadow-md);
    }

    .modal-btn-danger:hover {
        background: #b91c1c;
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(220, 38, 38, 0.3);
    }

    /* RTL adjustments */
    body {
        direction: rtl;
        text-align: right;
    }

    .amount {
        direction: ltr;
        text-align: left;
    }

    .form-control[type="number"] {
        text-align: left;
        direction: ltr;
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .page-header h1 {
            font-size: 1.75rem;
        }
        
        .filter-row {
            flex-direction: column;
        }
        
        .filter-group {
            width: 100%;
        }
        
        .table-header {
            flex-direction: column;
            gap: 1rem;
        }
        
        .data-table {
            font-size: 0.875rem;
        }
        
        .action-buttons {
            flex-direction: column;
        }

        .modal-content {
            margin: 1rem;
            max-height: 95vh;
        }

        .modal-form-grid {
            grid-template-columns: 1fr;
        }

        .modal-footer {
            flex-direction: column;
        }

        .modal-footer-left,
        .modal-footer-right {
            width: 100%;
            justify-content: center;
        }
    }

    /* Modal */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        backdrop-filter: blur(5px);
        z-index: 1000;
        animation: fadeIn 0.3s ease-out;
    }

    @keyframes fadeIn {
        from { opacity: 0; }
        to { opacity: 1; }
    }

    .modal.active {
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-content {
        background: var(--white-color);
        border-radius: 20px;
        width: 90%;
        max-width: 800px;
        max-height: 90vh;
        overflow-y: auto;
        animation: slideUp 0.4s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        box-shadow: var(--shadow-xl);
    }

    @keyframes slideUp {
        from {
            opacity: 0;
            transform: translateY(100px) rotateX(10deg);
        }
        to {
            opacity: 1;
            transform: translateY(0) rotateX(0);
        }
    }

    .modal-header {
        background: linear-gradient(135deg, var(--primary-color) 0%, #0a2e3a 100%);
        color: var(--white-color);
        padding: 1.5rem;
        border-radius: 20px 20px 0 0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .modal-title {
        font-size: 1.3rem;
        font-weight: 600;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .modal-close {
        width: 35px;
        height: 35px;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.1);
        border: none;
        color: var(--white-color);
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .modal-close:hover {
        background: rgba(255, 255, 255, 0.2);
        transform: rotate(90deg);
    }

    .modal-body {
        padding: 2rem;
    }

    .form-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 1.5rem;
    }

    .form-card {
        background: var(--gray-light);
        padding: 1.5rem;
        border-radius: 12px;
        border: 2px solid transparent;
        transition: var(--transition);
    }

    .form-card:hover {
        border-color: var(--gold-color);
        transform: translateY(-2px);
    }

    .form-card-title {
        font-size: 1rem;
        font-weight: 600;
        color: var(--primary-color);
        margin-bottom: 1rem;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .modal-footer {
        padding: 1.5rem;
        border-top: 1px solid var(--border-color);
        display: flex;
        justify-content: flex-end;
        gap: 1rem;
    }

    .btn {
        padding: 0.75rem 1.5rem;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        cursor: pointer;
        transition: var(--transition);
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .btn-outline {
        background: var(--white-color);
        color: var(--text-dark);
        border: 2px solid var(--border-color);
    }

    .btn-outline:hover {
        background: var(--gray-light);
        border-color: var(--text-light);
        transform: translateY(-2px);
    }

    .btn-gold {
        background: linear-gradient(135deg, var(--gold-color) 0%, #f4d03f 100%);
        color: var(--primary-color);
        box-shadow: var(--shadow-md);
    }

    .btn-gold:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 20px rgba(212, 175, 55, 0.3);
    }
</style>
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <h1>
            <i class="fas fa-exchange-alt"></i>
            سندات التحويل بين الحسابات
        </h1>
        <div class="subtitle">
            إدارة ومتابعة جميع عمليات التحويل بين الحسابات
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-container">
        <div class="row">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card total">
                    <div class="stat-icon">
                        <i class="fas fa-exchange-alt"></i>
                    </div>
                    <div class="stat-value" id="total-count">{{ $statistics['total_count'] ?? 0 }}</div>
                    <div class="stat-label">إجمالي التحويلات</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card posted">
                    <div class="stat-icon">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <div class="stat-value" id="posted-count">{{ $statistics['posted_count'] ?? 0 }}</div>
                    <div class="stat-label">التحويلات المرحلة</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card draft">
                    <div class="stat-icon">
                        <i class="fas fa-edit"></i>
                    </div>
                    <div class="stat-value" id="draft-count">{{ $statistics['draft_count'] ?? 0 }}</div>
                    <div class="stat-label">التحويلات المسودة</div>
                </div>
            </div>
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stat-card today">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div class="stat-value" id="today-count">{{ $statistics['today_count'] ?? 0 }}</div>
                    <div class="stat-label">تحويلات اليوم</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters and Controls -->
    <div class="controls-section">
        <div class="filter-row">
            <div class="filter-group">
                <label class="filter-label">البحث</label>
                <input type="text" class="filter-control" id="search-input" placeholder="رقم التحويل أو الوصف...">
            </div>
            <div class="filter-group">
                <label class="filter-label">الحالة</label>
                <select class="filter-control" id="status-filter">
                    <option value="">جميع الحالات</option>
                    <option value="posted">مرحل</option>
                    <option value="draft">مسودة</option>
                </select>
            </div>
            <div class="filter-group">
                <label class="filter-label">من تاريخ</label>
                <input type="date" class="filter-control" id="date-from" value="{{ date('Y-m-d') }}">
            </div>
            <div class="filter-group">
                <label class="filter-label">إلى تاريخ</label>
                <input type="date" class="filter-control" id="date-to" value="{{ date('Y-m-d') }}">
            </div>
            <div class="filter-group">
                <label class="filter-label">&nbsp;</label>
                <div>
                    <button type="button" class="btn-filter" onclick="applyFilters()">
                        <i class="fas fa-search me-1"></i>
                        بحث
                    </button>
                    <button type="button" class="btn-reset me-2" onclick="resetFilters()">
                        <i class="fas fa-undo me-1"></i>
                        إعادة تعيين
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Create/Edit Form -->
  

    <!-- Modal for Add Entry -->
    <div class="modal" id="entryModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title">
                    <i class="fas fa-plus-circle"></i>
                    إضافة قيد محاسبي جديد
                </h3>
                <button class="modal-close" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="modal-body">
                <div class="form-grid">
                    <div class="form-card">
                        <h4 class="form-card-title">
                            <i class="fas fa-info-circle"></i>
                            معلومات أساسية
                        </h4>
                        <div class="form-group">
                            <label>رقم القيد</label>
                            <input type="text" id="modal-voucher-number" class="form-control" placeholder="تلقائي" readonly>
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>التاريخ</label>
                            <input type="date" id="modal-entry-date" class="form-control" name="date">
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>الوصف</label>
                            <input type="text" id="modal-description" class="form-control" placeholder="أدخل وصف القيد" name="description">
                            <span class="invalid-feedback"></span>
                        </div>
                    </div>

                    <div class="form-card">
                        <h4 class="form-card-title">
                            <i class="fas fa-exchange-alt"></i>
                            القيود المحاسبية
                        </h4>
                        <div class="form-group">
                            <label>الحساب المدين</label>
                            <select id="modal-debit-account" class="form-control" name="from_account_id">
                                <option value="">اختر الحساب</option>
                                @foreach($cashAccounts ?? [] as $account)
                                    <option value="{{ $account->AccountID ?? $account->id }}">{{ $account->AccountName ?? $account->name }}</option>
                                @endforeach
                            </select>
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>الحساب الدائن</label>
                            <select id="modal-credit-account" class="form-control" name="to_account_id">
                                <option value="">اختر الحساب</option>
                                @foreach($cashAccounts ?? [] as $account)
                                    <option value="{{ $account->AccountID ?? $account->id }}">{{ $account->AccountName ?? $account->name }}</option>
                                @endforeach
                            </select>
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>المبلغ</label>
                            <input type="number" id="modal-amount" class="form-control" placeholder="0.00" step="0.01" name="amount">
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>العملة</label>
                            <select id="modal-currency" class="form-control" name="currency_id">
                                <option value="">اختر العملة</option>
                                @foreach($currencies ?? [] as $currency)
                                    <option value="{{ $currency->CurrencyID ?? $currency->id }}" data-id="{{ $currency->CurrencyID ?? $currency->id }}">
                                        {{ $currency->CurrencyCode ?? $currency->code }}
                                    </option>
                                @endforeach
                            </select>
                            <span class="invalid-feedback"></span>
                        </div>
                    </div>

                    <div class="form-card">
                        <h4 class="form-card-title">
                            <i class="fas fa-cog"></i>
                            إعدادات إضافية
                        </h4>
                        <div class="form-group">
                            <label>المرجع</label>
                            <input type="text" id="modal-reference" class="form-control" placeholder="رقم المستند المرجعي" name="reference_number">
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>الملاحظات</label>
                            <textarea id="modal-notes" class="form-control" rows="3" placeholder="أي ملاحظات إضافية" name="notes"></textarea>
                            <span class="invalid-feedback"></span>
                        </div>
                        <div class="form-group">
                            <label>الحالة</label>
                            <select id="modal-status" class="form-control" name="status">
                                <option value="draft">مسودة</option>
                                <option value="posted">مرحل</option>
                            </select>
                            <span class="invalid-feedback"></span>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button class="btn btn-outline" onclick="closeModal()">
                    <i class="fas fa-times"></i>
                    إلغاء
                </button>
                <button class="btn btn-gold" onclick="saveEntry()">
                    <i class="fas fa-save"></i>
                    حفظ القيد
                </button>
            </div>
        </div>
    </div>

    <!-- Data Table -->
    <div class="table-container">
        <div class="table-header">
            <div class="table-title">
                <i class="fas fa-list"></i>
                قائمة التحويلات بين الحسابات
            </div>
            <button class="btn-create" onclick="openModal()">
                <i class="fas fa-plus"></i>
                إنشاء تحويل جديد
            </button>
        </div>

        <div id="table-loading" class="loading-state">
            <div class="spinner-border text-primary" role="status">
                <span class="visually-hidden">جاري التحميل...</span>
            </div>
            <p class="mt-2">جاري تحميل البيانات...</p>
        </div>

        <div id="table-content" style="display: none;">
        </div>
    </div>
</div>

<!-- Toast Container -->
<div class="toast-container" id="toast-container"></div>

@endsection

@push('scripts')
<script>
let currentPage = 1;
let currentFilters = {};

document.addEventListener('DOMContentLoaded', function() {
    loadVouchers();
    updateStatistics();
    
    // إعداد البحث التلقائي
    let searchTimeout;
    document.getElementById('search-input').addEventListener('input', function() {
        clearTimeout(searchTimeout);
        searchTimeout = setTimeout(() => {
            applyFilters();
        }, 500);
    });
    
    // تحديث الإحصائيات كل 30 ثانية
    setInterval(updateStatistics, 30000);
});

// تحميل التحويلات
async function loadVouchers(page = 1) {
    try {
        showLoading(true);

        const params = new URLSearchParams({
            page: page,
            per_page: 15,
            ...currentFilters
        });

        const response = await fetch(`{{ route('transfer-vouchers.api.vouchers') }}?${params}`);
        const data = await response.json();

        if (data.success) {
            displayVouchers(data.data, data.pagination);
            currentPage = page;
        } else {
            showError('فشل في تحميل البيانات');
        }

    } catch (error) {
        console.error('خطأ في تحميل البيانات:', error);
        showError('حدث خطأ في الاتصال بالخادم');
    } finally {
        showLoading(false);
    }
}

// تحديث الإحصائيات
async function updateStatistics() {
    try {
        const response = await fetch('{{ route('transfer-vouchers.api.statistics') }}');
        const data = await response.json();
        
        if (data.success) {
            document.querySelector('.stat-card.total .stat-value').textContent = data.total;
            document.querySelector('.stat-card.posted .stat-value').textContent = data.posted;
            document.querySelector('.stat-card.draft .stat-value').textContent = data.draft;
            document.querySelector('.stat-card.today .stat-value').textContent = data.today;
        }
    } catch (error) {
        console.error('خطأ في تحديث الإحصائيات:', error);
    }
}

// عرض النموذج لإنشاء تحويل جديد
function showCreateForm() {
    document.getElementById('form-title').innerHTML = '<i class="fas fa-plus-circle"></i> إنشاء تحويل جديد';
    document.getElementById('submit-text').textContent = 'حفظ التحويل';
    document.getElementById('transfer_id').value = '';

    resetForm();
    loadVoucherNumber();
    setupForm();

    document.getElementById('transfer-form-container').style.display = 'block';
    document.getElementById('transfer-form-container').scrollIntoView({ behavior: 'smooth' });
}

// عرض النموذج لتعديل تحويل
async function showEditForm(transferId) {
    try {
        const response = await fetch(`/transfer-vouchers/${transferId}`);
        const data = await response.json();

        if (data.success) {
            const transfer = data.data;

            document.getElementById('form-title').innerHTML = '<i class="fas fa-edit"></i> تعديل التحويل';
            document.getElementById('submit-text').textContent = 'تحديث التحويل';
            document.getElementById('transfer_id').value = transferId;

            // ملء البيانات
            document.getElementById('transfer-number').textContent = transfer.voucher_number;
            document.getElementById('date').value = transfer.date;
            document.getElementById('description').value = transfer.description;
            document.getElementById('amount').value = transfer.amount;
            document.getElementById('currency_id').value = transfer.currency_id;
            document.getElementById('transfer_method').value = transfer.transfer_method;
            document.getElementById('from_account_id').value = transfer.from_account_id;
            document.getElementById('from_account_search').value = transfer.from_account_name;
            document.getElementById('to_account_id').value = transfer.to_account_id;
            document.getElementById('to_account_search').value = transfer.to_account_name;
            document.getElementById('reference_number').value = transfer.reference_number || '';
            document.getElementById('notes').value = transfer.notes || '';
            document.getElementById('auto_post').checked = false;
            document.getElementById('send_notification').checked = false;

            setupForm();

            document.getElementById('transfer-form-container').style.display = 'block';
            document.getElementById('transfer-form-container').scrollIntoView({ behavior: 'smooth' });
        } else {
            showToast('فشل في تحميل بيانات التحويل', 'error');
        }
    } catch (error) {
        console.error('خطأ في تحميل بيانات التحويل:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// إخفاء النموذج
function hideForm() {
    const formContainer = document.getElementById('transfer-form-container');
    formContainer.style.animation = 'slideOutUp 0.3s ease-out';
    setTimeout(() => {
        formContainer.style.display = 'none';
        formContainer.style.animation = '';
        resetForm();
    }, 300);
}

// تحميل رقم الفاتورة
async function loadVoucherNumber() {
    try {
        const response = await fetch('{{ route("transfer-vouchers.api.generate-number") }}');
        const data = await response.json();

        if (data.success) {
            document.getElementById('transfer-number').textContent = data.voucher_number;
        }
    } catch (error) {
        console.error('خطأ في تحميل رقم الفاتورة:', error);
        document.getElementById('transfer-number').textContent = 'خطأ في التحميل';
    }
}

// إعداد النموذج
function setupForm() {
    // تعيين التاريخ الحالي إذا كان فارغاً
    if (!document.getElementById('date').value) {
        const now = new Date();
        const year = now.getFullYear();
        const month = String(now.getMonth() + 1).padStart(2, '0');
        const day = String(now.getDate()).padStart(2, '0');
        const hours = String(now.getHours()).padStart(2, '0');
        const minutes = String(now.getMinutes()).padStart(2, '0');
        const currentDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
        document.getElementById('date').value = currentDateTime;
    }

    // إعداد البحث في الحسابات
    setupAccountSearch();

    // إعداد معالج الإرسال
    const form = document.getElementById('transfer-form');
    form.onsubmit = handleFormSubmit;
}

// إعداد البحث في الحسابات
function setupAccountSearch() {
    // بحث الحساب المصدر
    const fromSearchInput = document.getElementById('from_account_search');
    const fromResultsDiv = document.getElementById('from_account_results');
    const fromHiddenInput = document.getElementById('from_account_id');
    let fromSearchTimeout;

    fromSearchInput.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(fromSearchTimeout);

        if (query.length < 2) {
            fromResultsDiv.style.display = 'none';
            if (!document.getElementById('transfer_id').value) {
                fromHiddenInput.value = '';
            }
            return;
        }

        fromSearchTimeout = setTimeout(() => {
            searchAccounts(query, 'from');
        }, 300);
    });

    // بحث الحساب المستهدف
    const toSearchInput = document.getElementById('to_account_search');
    const toResultsDiv = document.getElementById('to_account_results');
    const toHiddenInput = document.getElementById('to_account_id');
    let toSearchTimeout;

    toSearchInput.addEventListener('input', function() {
        const query = this.value.trim();
        clearTimeout(toSearchTimeout);

        if (query.length < 2) {
            toResultsDiv.style.display = 'none';
            if (!document.getElementById('transfer_id').value) {
                toHiddenInput.value = '';
            }
            return;
        }

        toSearchTimeout = setTimeout(() => {
            searchAccounts(query, 'to');
        }, 300);
    });

    // إخفاء النتائج عند النقر خارجها
    document.addEventListener('click', function(e) {
        if (!fromSearchInput.contains(e.target) && !fromResultsDiv.contains(e.target)) {
            fromResultsDiv.style.display = 'none';
        }
        if (!toSearchInput.contains(e.target) && !toResultsDiv.contains(e.target)) {
            toResultsDiv.style.display = 'none';
        }
    });

    async function searchAccounts(query, type) {
        try {
            const response = await fetch(`{{ route("transfer-vouchers.api.search-accounts") }}?q=${encodeURIComponent(query)}`);
            const data = await response.json();

            if (data.success) {
                displaySearchResults(data.data, type);
            }
        } catch (error) {
            console.error('خطأ في البحث:', error);
        }
    }

    function displaySearchResults(accounts, type) {
        const resultsDiv = type === 'from' ? fromResultsDiv : toResultsDiv;
        
        if (accounts.length === 0) {
            resultsDiv.innerHTML = '<div class="search-result-item">لا توجد نتائج</div>';
        } else {
            resultsDiv.innerHTML = accounts.map(account => `
                <div class="search-result-item" onclick="selectAccount(${account.AccountID}, '${account.AccountName}', '${type}')">
                    <div class="search-result-name">${account.AccountName}</div>
                    <div class="search-result-type">${account.AccountType} - ${account.AccountCode}</div>
                </div>
            `).join('');
        }
        resultsDiv.style.display = 'block';
    }
}

// اختيار حساب من نتائج البحث
function selectAccount(accountId, accountName, type) {
    if (type === 'from') {
        document.getElementById('from_account_search').value = accountName;
        document.getElementById('from_account_id').value = accountId;
        document.getElementById('from_account_results').style.display = 'none';
    } else {
        document.getElementById('to_account_search').value = accountName;
        document.getElementById('to_account_id').value = accountId;
        document.getElementById('to_account_results').style.display = 'none';
    }
}

// معالج إرسال النموذج
async function handleFormSubmit(e) {
    e.preventDefault();

    // التحقق من صحة البيانات
    if (!validateForm()) {
        return;
    }

    const isEdit = document.getElementById('transfer_id').value;
    const url = isEdit ?
        `/transfer-vouchers/${isEdit}` :
        '/transfer-vouchers';

    try {
        showFormLoading(true);

        const formData = new FormData(document.getElementById('transfer-form'));
        if (isEdit) {
            formData.append('_method', 'PUT');
        }

        const response = await fetch(url, {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast(isEdit ? 'تم تحديث التحويل بنجاح' : 'تم إنشاء التحويل بنجاح', 'success');
            hideForm();
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'حدث خطأ أثناء حفظ التحويل', 'error');

            // عرض أخطاء التحقق
            if (data.errors) {
                displayValidationErrors(data.errors);
            }
        }

    } catch (error) {
        console.error('خطأ في الإرسال:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    } finally {
        showFormLoading(false);
    }
}

// التحقق من صحة النموذج
function validateForm() {
    let isValid = true;
    const requiredFields = ['amount', 'from_account_id', 'to_account_id', 'currency_id', 'date', 'description', 'transfer_method'];

    // مسح الأخطاء السابقة
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');

    requiredFields.forEach(fieldName => {
        const field = document.querySelector(`[name="${fieldName}"]`);
        if (!field || !field.value.trim()) {
            markFieldAsInvalid(field, 'هذا الحقل مطلوب');
            isValid = false;
        }
    });

    // التحقق من المبلغ
    const amount = document.getElementById('amount');
    if (amount.value && parseFloat(amount.value) <= 0) {
        markFieldAsInvalid(amount, 'المبلغ يجب أن يكون أكبر من صفر');
        isValid = false;
    }

    // التحقق من عدم تساوي الحسابات
    const fromAccountId = document.getElementById('from_account_id').value;
    const toAccountId = document.getElementById('to_account_id').value;

    if (fromAccountId && toAccountId && fromAccountId === toAccountId) {
        markFieldAsInvalid(document.getElementById('to_account_search'), 'لا يمكن أن يكون الحساب المصدر والمستهدف نفس الحساب');
        isValid = false;
    }

    return isValid;
}

// تمييز الحقل كخطأ
function markFieldAsInvalid(field, message) {
    if (field) {
        field.classList.add('is-invalid');
        const feedback = field.parentNode.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = message;
        }
    }
}

// عرض أخطاء التحقق
function displayValidationErrors(errors) {
    Object.keys(errors).forEach(fieldName => {
        // Try different selectors for modal form
        const field = document.querySelector(`[name="${fieldName}"]`);
        if (field && errors[fieldName][0]) {
            // Check if this field has a parent form-group with invalid-feedback
            const formGroup = field.closest('.form-group');
            if (formGroup) {
                field.classList.add('is-invalid');
                const feedback = formGroup.querySelector('.invalid-feedback');
                if (feedback) {
                    feedback.textContent = errors[fieldName][0];
                }
            } else {
                // Fallback for other form structures
                markFieldAsInvalid(field, errors[fieldName][0]);
            }
        }
    });
}

// إعادة تعيين النموذج
function resetForm() {
    const form = document.getElementById('transfer-form');
    form.reset();

    // إعادة تعيين التاريخ والوقت الحالي
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    const hours = String(now.getHours()).padStart(2, '0');
    const minutes = String(now.getMinutes()).padStart(2, '0');
    const currentDateTime = `${year}-${month}-${day}T${hours}:${minutes}`;
    document.getElementById('date').value = currentDateTime;

    // مسح الحقول المخفية
    document.getElementById('from_account_id').value = '';
    document.getElementById('to_account_id').value = '';
    document.getElementById('transfer_id').value = '';

    // مسح الأخطاء
    document.querySelectorAll('.is-invalid').forEach(el => el.classList.remove('is-invalid'));
    document.querySelectorAll('.invalid-feedback').forEach(el => el.textContent = '');

    // إخفاء نتائج البحث
    document.getElementById('from_account_results').style.display = 'none';
    document.getElementById('to_account_results').style.display = 'none';
}

// إظهار/إخفاء مؤشر تحميل النموذج
function showFormLoading(show) {
    const submitBtn = document.querySelector('#transfer-form button[type="submit"]');
    const form = document.getElementById('transfer-form');

    if (show) {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>جاري الحفظ...';
        form.style.opacity = '0.7';
    } else {
        submitBtn.disabled = false;
        const isEdit = document.getElementById('transfer_id').value;
        submitBtn.innerHTML = `<i class="fas fa-save me-1"></i>${isEdit ? 'تحديث التحويل' : 'حفظ التحويل'}`;
        form.style.opacity = '1';
    }
}

// عرض البيانات في الجدول
function displayVouchers(vouchers, pagination) {
    const tableContent = document.getElementById('table-content');

    if (vouchers.length === 0) {
        tableContent.innerHTML = `
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <h3>لا توجد تحويلات</h3>
                <p>لم يتم العثور على أي تحويلات بين الحسابات. ابدأ بإنشاء تحويل جديد.</p>
                <button class="btn-create" onclick="openModal()">
                    <i class="fas fa-plus me-1"></i>
                    إنشاء تحويل جديد
                </button>
            </div>
        `;
        return;
    }

    const tableHtml = `
        <table class="data-table">
            <thead>
                <tr>
                    <th>رقم الفاتورة</th>
                    <th>التاريخ</th>
                    <th>الوصف</th>
                    <th>من حساب</th>
                    <th>إلى حساب</th>
                    <th>المبلغ</th>
                    <th>الحالة</th>
                    <th>الإجراءات</th>
                </tr>
            </thead>
            <tbody>
                ${vouchers.map(voucher => `
                    <tr>
                        <td>
                            <span class="voucher-number">${voucher.voucher_number}</span>
                        </td>
                        <td>${formatDateTime(voucher.date)}</td>
                        <td>${voucher.description}</td>
                        <td>${voucher.from_account_name}</td>
                        <td>${voucher.to_account_name}</td>
                        <td>
                            <span class="amount">${parseFloat(voucher.amount).toLocaleString('en-US', {minimumFractionDigits: 2})} ${voucher.currency_code || ''}</span>
                        </td>
                        <td>
                            <span class="status-badge status-${voucher.status}">
                                ${voucher.status === 'posted' ? '<i class="fas fa-check"></i> مرحل' : '<i class="fas fa-clock"></i> مسودة'}
                            </span>
                        </td>
                        <td>
                            <button class="action-btn btn-view" onclick="viewVoucher(${voucher.id})" title="عرض">
                                <i class="fas fa-eye"></i>
                            </button>
                            ${voucher.status === 'draft' ? `
                                <button class="action-btn btn-view" onclick="showEditForm(${voucher.id})" title="تعديل">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="action-btn btn-post" onclick="postVoucher(${voucher.id})" title="ترحيل">
                                    <i class="fas fa-check"></i>
                                </button>
                                <button class="action-btn btn-delete" onclick="deleteVoucher(${voucher.id})" title="حذف">
                                    <i class="fas fa-trash"></i>
                                </button>
                            ` : `
                                <button class="action-btn btn-delete" onclick="unpostVoucher(${voucher.id})" title="إلغاء ترحيل">
                                    <i class="fas fa-undo"></i>
                                </button>
                            `}
                        </td>
                    </tr>
                `).join('')}
            </tbody>
        </table>

        <div class="pagination-container">
            <div class="pagination-info">
                عرض ${pagination.from} إلى ${pagination.to} من ${pagination.total} فاتورة
            </div>
            <div class="pagination-controls">
                <button class="page-btn" onclick="loadVouchers(1)" ${pagination.current_page === 1 ? 'disabled' : ''}>
                    <i class="fas fa-angle-double-right"></i>
                </button>
                <button class="page-btn" onclick="loadVouchers(${pagination.current_page - 1})" ${pagination.current_page === 1 ? 'disabled' : ''}>
                    <i class="fas fa-angle-right"></i>
                </button>

                ${Array.from({length: Math.min(5, pagination.last_page)}, (_, i) => {
                    const page = Math.max(1, pagination.current_page - 2) + i;
                    if (page <= pagination.last_page) {
                        return `<button class="page-btn ${page === pagination.current_page ? 'active' : ''}" onclick="loadVouchers(${page})">${page}</button>`;
                    }
                    return '';
                }).join('')}

                <button class="page-btn" onclick="loadVouchers(${pagination.current_page + 1})" ${pagination.current_page === pagination.last_page ? 'disabled' : ''}>
                    <i class="fas fa-angle-left"></i>
                </button>
                <button class="page-btn" onclick="loadVouchers(${pagination.last_page})" ${pagination.current_page === pagination.last_page ? 'disabled' : ''}>
                    <i class="fas fa-angle-double-left"></i>
                </button>
            </div>
        </div>
    `;

    tableContent.innerHTML = tableHtml;
}

// تطبيق الفلاتر
function applyFilters() {
    currentFilters = {
        search: document.getElementById('search-input').value,
        status: document.getElementById('status-filter').value,
        date_from: document.getElementById('date-from').value,
        date_to: document.getElementById('date-to').value
    };

    loadVouchers(1);
}

// إعادة تعيين الفلاتر
function resetFilters() {
    document.getElementById('search-input').value = '';
    document.getElementById('status-filter').value = '';
    document.getElementById('date-from').value = '{{ date('Y-m-d') }}';
    document.getElementById('date-to').value = '{{ date('Y-m-d') }}';
    
    currentFilters = {};
    loadVouchers(1);
}

// عرض التحميل
function showLoading(show) {
    const loadingDiv = document.getElementById('table-loading');
    const contentDiv = document.getElementById('table-content');
    
    if (show) {
        loadingDiv.style.display = 'block';
        contentDiv.style.display = 'none';
    } else {
        loadingDiv.style.display = 'none';
        contentDiv.style.display = 'block';
    }
}

// عرض رسالة خطأ
function showError(message) {
    showToast(message, 'error');
}

// عرض رسالة Toast
function showToast(message, type = 'success') {
    const container = document.getElementById('toast-container');
    const toast = document.createElement('div');
    toast.className = `toast ${type}`;
    
    const icon = type === 'success' ? 'fa-check-circle' : 
                 type === 'error' ? 'fa-exclamation-circle' : 
                 'fa-info-circle';
    
    toast.innerHTML = `
        <i class="fas ${icon}"></i>
        <span>${message}</span>
    `;
    
    container.appendChild(toast);
    
    setTimeout(() => {
        toast.style.animation = 'slideOutRight 0.3s ease';
        setTimeout(() => {
            container.removeChild(toast);
        }, 300);
    }, 3000);
}

// تنسيق التاريخ والوقت
function formatDateTime(dateTime) {
    const date = new Date(dateTime);
    return date.toLocaleDateString('ar-SA', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit'
    });
}



// ترحيل الفاتورة
async function postVoucher(voucherId) {
    if (!confirm('هل أنت متأكد من ترحيل هذه الفاتورة؟')) {
        return;
    }

    try {
        const response = await fetch(`/transfer-vouchers/${voucherId}/post`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast('تم ترحيل الفاتورة بنجاح', 'success');
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'فشل في ترحيل الفاتورة', 'error');
        }
    } catch (error) {
        console.error('خطأ في ترحيل الفاتورة:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// إلغاء ترحيل الفاتورة
async function unpostVoucher(voucherId) {
    if (!confirm('هل أنت متأكد من إلغاء ترحيل هذه الفاتورة؟')) {
        return;
    }

    try {
        const response = await fetch(`/transfer-vouchers/${voucherId}/unpost`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast('تم إلغاء ترحيل الفاتورة بنجاح', 'success');
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'فشل في إلغاء ترحيل الفاتورة', 'error');
        }
    } catch (error) {
        console.error('خطأ في إلغاء ترحيل التحويل:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// حذف الفاتورة
async function deleteVoucher(voucherId) {
    if (!confirm('هل أنت متأكد من حذف هذه الفاتورة؟ لا يمكن التراجع عن هذه العملية.')) {
        return;
    }

    try {
        const response = await fetch(`/transfer-vouchers/${voucherId}`, {
            method: 'DELETE',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();

        if (data.success) {
            showToast('تم حذف الفاتورة بنجاح', 'success');
            loadVouchers(currentPage);
            updateStatistics();
        } else {
            showToast(data.message || 'فشل في حذف الفاتورة', 'error');
        }
    } catch (error) {
        console.error('خطأ في حذف الفاتورة:', error);
        showToast('حدث خطأ في الاتصال بالخادم', 'error');
    }
}

// إغلاق النموذج عند الضغط على ESC
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        if (document.getElementById('transfer-form-container').style.display === 'block') {
            hideForm();
        }
    }
});

// إضافة حركات CSS
const style = document.createElement('style');
style.textContent = `
    @keyframes slideOutUp {
        to {
            opacity: 0;
            transform: translateY(-30px);
        }
    }
    @keyframes slideOutRight {
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }
`;
document.head.appendChild(style);

// Modal Functions
async function openModal() {
    // Set today's date
    const today = new Date();
    const year = today.getFullYear();
    const month = String(today.getMonth() + 1).padStart(2, '0');
    const day = String(today.getDate()).padStart(2, '0');
    const todayDate = `${year}-${month}-${day}`;
    
    document.getElementById('modal-entry-date').value = todayDate;
    
    // Set default currency to YER
    document.getElementById('modal-currency').value = 'YER';
    
    // Set default status to draft
    document.getElementById('modal-status').value = 'draft';
    
    // Generate voucher number
    await generateVoucherNumber();
    
    // Load accounts and currencies
    await loadAccountsForModal();
    
    // Clear other fields
    document.getElementById('modal-description').value = '';
    document.getElementById('modal-debit-account').value = '';
    document.getElementById('modal-credit-account').value = '';
    document.getElementById('modal-amount').value = '';
    document.getElementById('modal-reference').value = '';
    document.getElementById('modal-notes').value = '';
    
    document.getElementById('entryModal').classList.add('active');
    document.body.style.overflow = 'hidden';
}

function closeModal() {
    document.getElementById('entryModal').classList.remove('active');
    document.body.style.overflow = 'auto';
}

// Generate voucher number
async function generateVoucherNumber() {
    try {
        const response = await fetch('{{ route("transfer-vouchers.api.generate-number") }}');
        const data = await response.json();
        if (data.success) {
            document.getElementById('modal-voucher-number').value = data.voucher_number;
        }
    } catch (error) {
        console.error('خطأ في توليد رقم الفاتورة:', error);
        document.getElementById('modal-voucher-number').value = 'خطأ';
    }
}

// Store currencies globally for reference in saveEntry
window.currenciesMap = {};

// Load accounts and currencies from API
async function loadAccountsForModal() {
    try {
        // جلب البيانات بشكل متوازي
        const [accountsRes, currenciesRes] = await Promise.all([
            fetch('/api/all-accounts'),
            fetch('/api/currencies')
        ]);

        const accountsData = await accountsRes.json();
        const currenciesData = await currenciesRes.json();

        // تحديث قائمة الحسابات المدين
        const debitSelect = document.getElementById('modal-debit-account');
        debitSelect.innerHTML = '<option value="">اختر الحساب المدين</option>';
        
        if (accountsData.success && Array.isArray(accountsData.data)) {
            accountsData.data.forEach(account => {
                const option = document.createElement('option');
                option.value = account.id;
                option.textContent = `${account.name} (${account.type})`;
                debitSelect.appendChild(option);
            });
        }

        // تحديث قائمة الحسابات الدائن
        const creditSelect = document.getElementById('modal-credit-account');
        creditSelect.innerHTML = '<option value="">اختر الحساب الدائن</option>';
        
        if (accountsData.success && Array.isArray(accountsData.data)) {
            accountsData.data.forEach(account => {
                const option = document.createElement('option');
                option.value = account.id;
                option.textContent = `${account.name} (${account.type})`;
                creditSelect.appendChild(option);
            });
        }

        // تحديث قائمة العملات
        const currencySelect = document.getElementById('modal-currency');
        if (Array.isArray(currenciesData)) {
            currencySelect.innerHTML = '';
            currenciesData.forEach(currency => {
                const code = currency.CurrencyCode || currency.code;
                const id = currency.CurrencyID || currency.id;
                const name = currency.CurrencyName || currency.name || code;
                
                const option = document.createElement('option');
                option.value = code;
                option.dataset.id = id; // Store ID in dataset
                option.textContent = `${name} (${code})`;
                currencySelect.appendChild(option);
                
                // Store in global map for later use
                window.currenciesMap[code] = id;
            });
            // Set default to YER
            currencySelect.value = 'YER';
        }

    } catch (error) {
        console.error('خطأ في تحميل البيانات:', error);
        showToast('حدث خطأ في تحميل البيانات من النظام', 'error');
    }
}

// Close modal on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeModal();
    }
});

// Close modal on outside click
document.getElementById('entryModal')?.addEventListener('click', function(e) {
    if (e.target === this) {
        closeModal();
    }
});

// Save Entry
async function saveEntry() {
    // Validate required fields
    const entryDate = document.getElementById('modal-entry-date').value;
    const description = document.getElementById('modal-description').value;
    const debitAccount = document.getElementById('modal-debit-account').value;
    const creditAccount = document.getElementById('modal-credit-account').value;
    const amount = document.getElementById('modal-amount').value;
    const currency = document.getElementById('modal-currency').value;
    const reference = document.getElementById('modal-reference').value;
    const status = document.getElementById('modal-status').value;
    
    // Validation
    if (!entryDate) {
        showToast('يرجى اختيار التاريخ', 'error');
        return;
    }
    
    if (!description.trim()) {
        showToast('يرجى إدخال الوصف', 'error');
        return;
    }
    
    if (!debitAccount || !creditAccount) {
        showToast('يرجى اختيار الحسابات المدينة والدائنة', 'error');
        return;
    }
    
    if (debitAccount === creditAccount) {
        showToast('لا يمكن تحويل المبلغ إلى نفس الحساب', 'error');
        return;
    }
    
    if (!amount || parseFloat(amount) <= 0) {
        showToast('يرجى إدخال مبلغ صحيح وأكبر من صفر', 'error');
        return;
    }
    
    try {
        // Prepare JSON data
        const payload = {
            date: entryDate,
            description: description,
            from_account_id: debitAccount,
            to_account_id: creditAccount,
            amount: parseFloat(amount),
            currency_id: getCurrencyId(currency),
            reference_number: reference,
            auto_post: status === 'posted' ? '1' : '0'
        };
        
        // Send to API
        const response = await fetch('{{ route("transfer-vouchers.store") }}', {
            method: 'POST',
            body: JSON.stringify(payload),
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content'),
                'Accept': 'application/json'
            }
        });

        const data = await response.json();
        
        if (data.success) {
            showToast(
                `✓ تم حفظ التحويل بنجاح\n` +
                `رقم السند: ${data.data?.voucher_number || voucherNumber}\n` +
                `المبلغ: ${amount} ${currency}`,
                'success'
            );
            
            closeModal();
            
            // Reload vouchers after save
            setTimeout(() => {
                loadVouchers(currentPage);
                updateStatistics();
            }, 500);
        } else {
            showToast(data.message || 'فشل في حفظ التحويل', 'error');
            if (data.errors) {
                console.error('Validation errors:', data.errors);
            }
        }
    } catch (error) {
        console.error('خطأ في إرسال البيانات:', error);
        showToast('حدث خطأ في الاتصال بالخادم. يرجى التحقق من الاتصال بالإنترنت', 'error');
    }
}

// Get currency ID from currency code
function getCurrencyId(currencyCode) {
    // Get it directly from the select element's data-id attribute
    const currencySelect = document.getElementById('modal-currency');
    const selectedOption = currencySelect.querySelector(`option[value="${currencyCode}"]`);
    
    if (selectedOption && selectedOption.dataset.id) {
        return parseInt(selectedOption.dataset.id);
    }
    
    // If no data-id found, try getting from global map
    const id = window.currenciesMap?.[currencyCode];
    if (id) {
        return id;
    }
    
    console.warn(`Currency ${currencyCode} not found, check database`);
    return null;
}
</script>
@endpush