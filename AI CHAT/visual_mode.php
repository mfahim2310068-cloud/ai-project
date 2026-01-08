<?php
// visual_mode.php
// Main Visual Interaction Mode Application
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Visual Interaction Chat (PHP Version)</title>
    <!-- Lucide Icons (via CDN for vanilla usage) -->
    <script src="https://unpkg.com/lucide@latest"></script>
    <!-- Fabric.js (Using v5.3 for CDN stability with standard global variable) -->
    <script src="https://unpkg.com/fabric@5.3.0/dist/fabric.min.js"></script>
    
    <style>
        :root {
            --primary-color: #646cff;
            --bg-color: #f0f2f5;
            --surface-color: #ffffff;
            --border-color: #e4e7eb;
        }

        body, html {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            overflow: hidden;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            background-color: var(--bg-color);
        }

        .app-container {
            display: flex;
            flex-direction: column;
            width: 100vw;
            height: 100vh;
        }

        /* Header */
        header {
            height: 60px;
            background: var(--surface-color);
            border-bottom: 1px solid var(--border-color);
            display: flex;
            align-items: center;
            padding: 0 20px;
            box-shadow: 0 1px 2px rgba(0,0,0,0.05);
            z-index: 10;
        }

        header h1 {
            font-size: 1.2rem;
            color: #1a1a1a;
            margin: 0;
        }

        /* Canvas Area */
        .canvas-wrapper {
            flex: 1;
            position: relative;
            overflow: hidden;
        }

        .canvas-container-dom {
            width: 100%;
            height: 100%;
            background-color: #ffffff;
        }

        /* Floating Toolbar */
        .toolbar {
            position: absolute;
            top: 50%;
            left: 20px;
            transform: translateY(-50%);
            background: var(--surface-color);
            padding: 12px 8px;
            border-radius: 12px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            display: flex;
            flex-direction: column;
            gap: 12px;
            z-index: 20;
        }

        .toolbar-group {
            display: flex;
            flex-direction: column;
            gap: 8px;
            align-items: center;
        }

        .toolbar-divider {
            height: 1px;
            background: var(--border-color);
            width: 100%;
            margin: 4px 0;
        }

        .toolbar-spacer {
            flex: 1; 
            min-height: 20px; 
        }

        /* Buttons */
        .tool-btn {
            width: 40px;
            height: 40px;
            border: none;
            background: transparent;
            border-radius: 8px;
            color: #666;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }

        .tool-btn:hover {
            background: var(--bg-color);
            color: var(--primary-color);
        }

        .tool-btn.active {
            background: #eef2ff;
            color: var(--primary-color);
        }

        .ai-btn { color: #8b5cf6; }
        .ai-btn:hover { background: #f5f3ff; color: #7c3aed; }

        .send-btn { background: var(--primary-color); color: white; }
        .send-btn:hover { background: #535bf2; color: white; }

        .color-picker {
            width: 32px;
            height: 32px;
            padding: 0;
            border: none;
            border-radius: 50%;
            overflow: hidden;
            cursor: pointer;
        }
    </style>
</head>
<body>

<div class="app-container">
    <header>
        <h1>Visual Interaction Chat (PHP)</h1>
    </header>
    
    <div class="canvas-wrapper" id="canvasWrapper">
        <div class="toolbar">
            <!-- Tools -->
            <div class="toolbar-group">
                <button class="tool-btn active" id="btn-pencil" title="Pencil">
                    <i data-lucide="pen"></i>
                </button>
                <button class="tool-btn" id="btn-eraser" title="Eraser">
                    <i data-lucide="eraser"></i>
                </button>
            </div>

            <div class="toolbar-divider"></div>

            <!-- Shapes -->
            <div class="toolbar-group">
                <button class="tool-btn" id="btn-circle" title="Add Circle">
                    <i data-lucide="circle"></i>
                </button>
                <button class="tool-btn" id="btn-rect" title="Add Rectangle">
                    <i data-lucide="square"></i>
                </button>
            </div>

            <div class="toolbar-divider"></div>

            <!-- Image Upload -->
            <div class="toolbar-group">
                <label class="tool-btn input-label" title="Upload Image">
                    <i data-lucide="image"></i>
                    <input type="file" id="inp-image" accept="image/*" style="display: none;">
                </label>
            </div>

            <div class="toolbar-divider"></div>

            <!-- Color Picker -->
            <div class="toolbar-group">
                <input type="color" id="inp-color" class="color-picker" value="#000000">
            </div>

            <div class="toolbar-divider"></div>

            <!-- Undo/Redo -->
            <div class="toolbar-group">
                <button class="tool-btn" id="btn-undo" title="Undo">
                    <i data-lucide="undo-2"></i>
                </button>
                <button class="tool-btn" id="btn-redo" title="Redo">
                    <i data-lucide="redo-2"></i>
                </button>
            </div>

            <div class="toolbar-spacer"></div>

            <!-- Actions -->
            <button class="tool-btn ai-btn" id="btn-ai" title="AI Magic">
                <i data-lucide="sparkles"></i>
            </button>

            <button class="tool-btn send-btn" id="btn-send" title="Send">
                <i data-lucide="send"></i>
            </button>
        </div>

        <div class="canvas-container-dom" id="canvasContainer">
            <canvas id="c"></canvas>
        </div>
    </div>
</div>

<script>
    // Initialize Lucide Icons
    lucide.createIcons();

    // App State
    let canvas;
    let activeTool = 'pencil';
    let brushColor = '#000000';
    let brushWidth = 3;

    // Undo/Redo State
    const history = [];
    let historyStep = -1;
    let isUndoRedo = false;

    // DOM Elements
    const container = document.getElementById('canvasContainer');
    const wrapper = document.getElementById('canvasWrapper');

    // --- Initialization ---
    function initCanvas() {
        canvas = new fabric.Canvas('c', {
            isDrawingMode: true,
            backgroundColor: '#ffffff',
            selection: true
        });

        // Set Initial Brush
        canvas.freeDrawingBrush = new fabric.PencilBrush(canvas);
        canvas.freeDrawingBrush.color = brushColor;
        canvas.freeDrawingBrush.width = brushWidth;

        // Resize Logic
        const resizeCanvas = () => {
            canvas.setWidth(container.offsetWidth);
            canvas.setHeight(container.offsetHeight);
            canvas.renderAll();
        };
        window.addEventListener('resize', resizeCanvas);
        resizeCanvas();

        // History Listeners
        canvas.on('object:added', saveHistory);
        canvas.on('object:modified', saveHistory);
        canvas.on('object:removed', saveHistory);
        canvas.on('path:created', saveHistory);

        saveHistory(); // Initial state
    }

    // --- History Functions ---
    function saveHistory() {
        if (isUndoRedo) return;

        // Remove future states
        if (historyStep < history.length - 1) {
            history.splice(historyStep + 1);
        }

        history.push(JSON.stringify(canvas));
        historyStep = history.length - 1;

        // Limit size
        if (history.length > 50) {
            history.shift();
            historyStep--;
        }
    }

    function undo() {
        if (historyStep > 0) {
            isUndoRedo = true;
            historyStep--;
            const previousState = history[historyStep];
            canvas.loadFromJSON(previousState, () => {
                canvas.renderAll();
                isUndoRedo = false;
            });
        }
    }

    function redo() {
        if (historyStep < history.length - 1) {
            isUndoRedo = true;
            historyStep++;
            const nextState = history[historyStep];
            canvas.loadFromJSON(nextState, () => {
                canvas.renderAll();
                isUndoRedo = false;
            });
        }
    }

    // --- Tool Logic ---
    function setActiveTool(tool) {
        // UI Updates
        document.querySelectorAll('.tool-btn').forEach(btn => btn.classList.remove('active'));
        if(tool === 'pencil') document.getElementById('btn-pencil').classList.add('active');
        if(tool === 'eraser') document.getElementById('btn-eraser').classList.add('active');

        activeTool = tool;

        if (tool === 'pencil') {
            canvas.isDrawingMode = true;
            canvas.freeDrawingBrush = new fabric.PencilBrush(canvas);
            canvas.freeDrawingBrush.color = brushColor;
            canvas.freeDrawingBrush.width = brushWidth;
        } else if (tool === 'eraser') {
            canvas.isDrawingMode = true;
            // Native EraserBrush is not in standard Fabric v5 build usually, 
            // so we stick to White Brush fallback for this Vanilla version to ensure it works.
            canvas.freeDrawingBrush = new fabric.PencilBrush(canvas);
            canvas.freeDrawingBrush.color = '#ffffff';
            canvas.freeDrawingBrush.width = brushWidth * 5;
        } else {
            canvas.isDrawingMode = false;
        }
    }

    // --- Event Listeners ---
    document.addEventListener('DOMContentLoaded', () => {
        initCanvas();

        // Tools
        document.getElementById('btn-pencil').onclick = () => setActiveTool('pencil');
        document.getElementById('btn-eraser').onclick = () => setActiveTool('eraser');

        // Shapes
        document.getElementById('btn-circle').onclick = () => {
            const circle = new fabric.Circle({
                left: canvas.width / 2, top: canvas.height / 2,
                fill: brushColor, radius: 30, originX: 'center', originY: 'center'
            });
            canvas.add(circle);
            setActiveTool('pencil'); // Reset
        };
        document.getElementById('btn-rect').onclick = () => {
            const rect = new fabric.Rect({
                left: canvas.width / 2, top: canvas.height / 2,
                fill: brushColor, width: 60, height: 60, originX: 'center', originY: 'center'
            });
            canvas.add(rect);
            setActiveTool('pencil');
        };

        // Color
        document.getElementById('inp-color').onchange = (e) => {
            brushColor = e.target.value;
            if(canvas.freeDrawingBrush) canvas.freeDrawingBrush.color = brushColor;
            // Update selected object if any
            const activeObj = canvas.getActiveObject();
            if(activeObj) {
                activeObj.set('fill', brushColor);
                canvas.requestRenderAll();
                saveHistory();
            }
        };

        // Image Upload
        document.getElementById('inp-image').onchange = (e) => {
            const file = e.target.files[0];
            if(!file) return;
            const reader = new FileReader();
            reader.onload = (f) => {
                fabric.Image.fromURL(f.target.result, (img) => {
                    img.scaleToWidth(200);
                    canvas.add(img);
                    canvas.centerObject(img);
                    canvas.setActiveObject(img);
                    saveHistory();
                });
            };
            reader.readAsDataURL(file);
        };

        // Undo/Redo
        document.getElementById('btn-undo').onclick = undo;
        document.getElementById('btn-redo').onclick = redo;

        // AI & Send
        document.getElementById('btn-ai').onclick = () => {
            alert("AI Magic (PHP/Vanilla): Connecting to AI Service...");
            // Simulate AI delay
            setTimeout(() => {
                alert("Simulated AI: Image processed successfully.");
            }, 1000);
        };

        document.getElementById('btn-send').onclick = () => {
            const dataURL = canvas.toDataURL({ format: 'png' });
            console.log("Send DataURL:", dataURL);
            alert("Image sent! DataURL logged to console.");
        };
    });

</script>
</body>
</html>
