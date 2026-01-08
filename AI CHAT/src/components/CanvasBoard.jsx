import React, { useEffect, useRef, forwardRef, useImperativeHandle, useState } from 'react';
import * as fabric from 'fabric';

const CanvasBoard = forwardRef(({ activeTool, brushColor, brushWidth = 3 }, ref) => {
    const canvasRef = useRef(null);
    const fabricCanvas = useRef(null);
    const containerRef = useRef(null);

    // Undo/Redo State
    const historyRef = useRef([]);
    const historyStepRef = useRef(-1);
    const isUndoRedoRef = useRef(false);

    // Initialize Fabric Canvas
    useEffect(() => {
        if (!canvasRef.current || !containerRef.current) return;

        const canvas = new fabric.Canvas(canvasRef.current, {
            isDrawingMode: true,
            backgroundColor: '#ffffff',
            selection: true,
        });

        fabricCanvas.current = canvas;

        const resizeCanvas = () => {
            if (!containerRef.current) return;
            canvas.setDimensions({
                width: containerRef.current.offsetWidth,
                height: containerRef.current.offsetHeight
            });
            canvas.renderAll();
        };

        window.addEventListener('resize', resizeCanvas);
        resizeCanvas(); // Initial resize

        // History Listeners
        const saveHistory = () => {
            if (isUndoRedoRef.current) return;

            // Remove 'future' states if we make a change while in the past
            if (historyStepRef.current < historyRef.current.length - 1) {
                historyRef.current = historyRef.current.slice(0, historyStepRef.current + 1);
            }

            historyRef.current.push(JSON.stringify(canvas));
            historyStepRef.current = historyRef.current.length - 1;

            // Limit history size (optional, prevent memory leaks)
            if (historyRef.current.length > 50) {
                historyRef.current.shift();
                historyStepRef.current--;
            }
        };

        // Initial state
        saveHistory();

        canvas.on('object:added', saveHistory);
        canvas.on('object:modified', saveHistory);
        canvas.on('object:removed', saveHistory);
        canvas.on('path:created', saveHistory); // Important for drawing

        return () => {
            canvas.dispose();
            window.removeEventListener('resize', resizeCanvas);
        };
    }, []);

    // Handle Tool Changes
    useEffect(() => {
        const canvas = fabricCanvas.current;
        if (!canvas) return;

        if (activeTool === 'pencil') {
            canvas.isDrawingMode = true;
            canvas.freeDrawingBrush = new fabric.PencilBrush(canvas);
            canvas.freeDrawingBrush.color = brushColor;
            canvas.freeDrawingBrush.width = brushWidth;
        } else if (activeTool === 'eraser') {
            canvas.isDrawingMode = true;
            // Try using EraserBrush if available in this build of Fabric
            if (fabric.EraserBrush) {
                canvas.freeDrawingBrush = new fabric.EraserBrush(canvas);
                canvas.freeDrawingBrush.width = brushWidth * 5;
            } else {
                // Fallback: Use white pencil (simple MVP) or notify user
                console.warn("EraserBrush not found in this Fabric version. Using white brush.");
                canvas.freeDrawingBrush = new fabric.PencilBrush(canvas);
                canvas.freeDrawingBrush.color = '#ffffff';
                canvas.freeDrawingBrush.width = brushWidth * 5;
            }
        } else {
            canvas.isDrawingMode = false;
        }
    }, [activeTool, brushColor, brushWidth]);

    // Expose methods to parent
    useImperativeHandle(ref, () => ({
        addRectangle: () => {
            const rect = new fabric.Rect({
                left: 100, top: 100, fill: brushColor, width: 60, height: 60,
            });
            fabricCanvas.current?.add(rect);
        },
        addCircle: () => {
            const circle = new fabric.Circle({
                left: 200, top: 100, fill: brushColor, radius: 30,
            });
            fabricCanvas.current?.add(circle);
        },
        addImage: (file) => {
            const reader = new FileReader();
            reader.onload = (f) => {
                const data = f.target.result;
                fabric.Image.fromURL(data).then((img) => {
                    img.scaleToWidth(200);
                    fabricCanvas.current?.add(img);
                    fabricCanvas.current?.centerObject(img);
                    fabricCanvas.current?.setActiveObject(img);
                    // Trigger save manually for async added objects
                    fabricCanvas.current?.fire('object:added');
                });
            };
            reader.readAsDataURL(file);
        },
        getDataURL: () => {
            return fabricCanvas.current?.toDataURL({ format: 'png' });
        },
        undo: () => {
            if (historyStepRef.current > 0) {
                isUndoRedoRef.current = true;
                historyStepRef.current -= 1;
                const previousState = historyRef.current[historyStepRef.current];
                fabricCanvas.current?.loadFromJSON(previousState, () => {
                    fabricCanvas.current?.renderAll();
                    isUndoRedoRef.current = false;
                });
            }
        },
        redo: () => {
            if (historyStepRef.current < historyRef.current.length - 1) {
                isUndoRedoRef.current = true;
                historyStepRef.current += 1;
                const nextState = historyRef.current[historyStepRef.current];
                fabricCanvas.current?.loadFromJSON(nextState, () => {
                    fabricCanvas.current?.renderAll();
                    isUndoRedoRef.current = false;
                });
            }
        }
    }));

    return (
        <div className="canvas-container" ref={containerRef}>
            <canvas ref={canvasRef} />
        </div>
    );
});

export default CanvasBoard;
