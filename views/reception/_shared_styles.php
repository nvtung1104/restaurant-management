<?php
// Shared styles for all reception pages
?>
<style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }
    
    body {
        background: linear-gradient(135deg, #0a0a0a 0%, #1a1410 50%, #0f0f0f 100%);
        color: #e0e0e0;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        min-height: 100vh;
        overflow-x: hidden;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(20px); }
        to { opacity: 1; transform: translateY(0); }
    }
    
    @keyframes slideIn {
        from { transform: translateX(-100%); }
        to { transform: translateX(0); }
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    
    .dashboard {
        display: flex;
        min-height: 100vh;
    }
    
    .sidebar {
        width: 280px;
        background: linear-gradient(180deg, #1a1410 0%, #0f0f0f 100%);
        color: white;
        border-right: 1px solid rgba(212, 165, 116, 0.2);
        position: fixed;
        top: 0;
        left: 0;
        height: 100vh;
        overflow-y: auto;
        overflow-x: hidden;
        z-index: 1000;
        display: flex;
        flex-direction: column;
        box-shadow: 4px 0 20px rgba(0, 0, 0, 0.5);
        animation: slideIn 0.5s ease-out;
    }
    
    .sidebar::-webkit-scrollbar {
        width: 0;
        display: none;
    }
    
    .sidebar h2 {
        padding: 30px 25px;
        border-bottom: 2px solid rgba(212, 165, 116, 0.3);
        font-size: 26px;
        background: linear-gradient(135deg, #d4a574 0%, #f4c794 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
        display: flex;
        align-items: center;
        gap: 15px;
        margin: 0;
    }
    
    .sidebar h2 i {
        -webkit-text-fill-color: #d4a574;
        font-size: 28px;
        filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.5));
    }
    
    .sidebar nav {
        flex: 1;
        display: flex;
        flex-direction: column;
        padding: 25px 20px;
    }
    
    .sidebar nav a {
        display: flex;
        align-items: center;
        gap: 15px;
        color: #c0c0c0;
        text-decoration: none;
        padding: 16px 18px;
        border-radius: 12px;
        transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        border: 1px solid transparent;
        font-size: 15px;
        font-weight: 500;
        margin-bottom: 10px;
        position: relative;
        overflow: hidden;
    }
    
    .sidebar nav a::before {
        content: '';
        position: absolute;
        top: 0;
        left: -100%;
        width: 100%;
        height: 100%;
        background: linear-gradient(90deg, transparent, rgba(212, 165, 116, 0.1), transparent);
        transition: left 0.5s;
    }
    
    .sidebar nav a:hover::before {
        left: 100%;
    }
    
    .sidebar nav a:hover {
        background: rgba(212, 165, 116, 0.15);
        border-color: rgba(212, 165, 116, 0.4);
        color: #f4c794;
        transform: translateX(5px);
        box-shadow: 0 4px 15px rgba(212, 165, 116, 0.2);
    }
    
    .sidebar nav a.active {
        background: linear-gradient(135deg, rgba(212, 165, 116, 0.3) 0%, rgba(212, 165, 116, 0.15) 100%);
        border-color: #d4a574;
        color: #f4c794;
        box-shadow: 0 6px 20px rgba(212, 165, 116, 0.3), inset 0 1px 0 rgba(255, 255, 255, 0.1);
        font-weight: 600;
    }
    
    .sidebar nav a.active::after {
        content: '';
        position: absolute;
        left: 0;
        top: 50%;
        transform: translateY(-50%);
        width: 4px;
        height: 60%;
        background: linear-gradient(180deg, #d4a574, #f4c794);
        border-radius: 0 4px 4px 0;
        box-shadow: 0 0 10px rgba(212, 165, 116, 0.5);
    }
    
    .sidebar nav a i {
        width: 24px;
        text-align: center;
        font-size: 18px;
        transition: transform 0.3s;
    }
    
    .sidebar nav a:hover i {
        transform: scale(1.2) rotate(5deg);
    }
    
    .nav-bottom {
        margin-top: auto;
        padding-top: 20px;
        border-top: 2px solid rgba(212, 165, 116, 0.2);
    }
    
    .nav-bottom a {
        background: rgba(0, 0, 0, 0.4);
    }
    
    .nav-bottom a:hover {
        background: rgba(212, 165, 116, 0.2);
    }
    
    .content {
        flex: 1;
        margin-left: 280px;
        padding: 35px;
        min-height: 100vh;
        animation: fadeIn 0.6s ease-out;
    }
    
    .page-header {
        background: linear-gradient(135deg, #1a1410 0%, #2a2420 50%, #1a1410 100%);
        border-radius: 16px;
        padding: 30px 35px;
        margin-bottom: 35px;
        border: 1px solid rgba(212, 165, 116, 0.3);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.4), inset 0 1px 0 rgba(255, 255, 255, 0.05);
        position: relative;
        overflow: hidden;
    }
    
    .page-header::before {
        content: '';
        position: absolute;
        top: -50%;
        right: -50%;
        width: 200%;
        height: 200%;
        background: radial-gradient(circle, rgba(212, 165, 116, 0.1) 0%, transparent 70%);
        animation: pulse 4s ease-in-out infinite;
    }
    
    .page-header h1 {
        font-size: 32px;
        color: #fff;
        margin: 0 0 12px 0;
        display: flex;
        align-items: center;
        gap: 15px;
        position: relative;
        z-index: 1;
        text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
    }
    
    .page-header h1 i {
        color: #d4a574;
        filter: drop-shadow(0 2px 8px rgba(212, 165, 116, 0.6));
    }
    
    .page-header p {
        color: #b0b0b0;
        margin: 0;
        position: relative;
        z-index: 1;
        font-size: 15px;
    }
    
    .page-header p strong {
        color: #f4c794;
        font-weight: 600;
        text-shadow: 0 1px 5px rgba(212, 165, 116, 0.3);
    }
    
    .alert {
        padding: 18px 24px;
        border-radius: 12px;
        margin-bottom: 25px;
        display: flex;
        align-items: center;
        gap: 12px;
        animation: fadeIn 0.5s ease-out;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }
    
    .alert.success {
        background: linear-gradient(135deg, rgba(81, 207, 102, 0.2) 0%, rgba(81, 207, 102, 0.1) 100%);
        color: #51cf66;
        border: 1px solid rgba(81, 207, 102, 0.4);
    }
    
    .alert.info {
        background: linear-gradient(135deg, rgba(77, 171, 247, 0.2) 0%, rgba(77, 171, 247, 0.1) 100%);
        color: #4dabf7;
        border: 1px solid rgba(77, 171, 247, 0.4);
    }
    
    .alert.error {
        background: linear-gradient(135deg, rgba(255, 107, 107, 0.2) 0%, rgba(255, 107, 107, 0.1) 100%);
        color: #ff6b6b;
        border: 1px solid rgba(255, 107, 107, 0.4);
    }
    
    .empty-state {
        text-align: center;
        padding: 100px 30px;
        background: linear-gradient(135deg, #1e1e1e 0%, #252525 100%);
        border-radius: 16px;
        border: 1px solid rgba(212, 165, 116, 0.2);
        box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
        animation: fadeIn 0.8s ease-out;
    }
    
    .empty-state i {
        font-size: 80px;
        color: #51cf66;
        margin-bottom: 25px;
        filter: drop-shadow(0 4px 15px rgba(81, 207, 102, 0.4));
        animation: pulse 2s ease-in-out infinite;
    }
    
    .empty-state h3 {
        color: #fff;
        margin-bottom: 12px;
        font-size: 24px;
        text-shadow: 0 2px 8px rgba(0, 0, 0, 0.3);
    }
    
    .empty-state p {
        color: #999;
        font-size: 16px;
    }
    
    @media (max-width: 1200px) {
        .sidebar {
            width: 250px;
        }
        
        .content {
            margin-left: 250px;
            padding: 25px;
        }
    }
    
    @media (max-width: 768px) {
        .sidebar {
            width: 220px;
        }
        
        .content {
            margin-left: 220px;
            padding: 20px;
        }
        
        .page-header h1 {
            font-size: 24px;
        }
    }
</style>
