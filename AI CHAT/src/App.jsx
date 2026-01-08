import { useState, useRef } from 'react'
import CanvasBoard from './components/CanvasBoard'
import Toolbar from './components/Toolbar'
import './index.css'

function App() {
    const [activeTool, setActiveTool] = useState('pencil');
    const [brushColor, setBrushColor] = useState('#000000');
    const canvasRef = useRef(null);

    const handleToolSelect = (tool) => {
        if (tool === 'rectangle') {
            canvasRef.current?.addRectangle();
            setActiveTool('pencil'); // Reset to pencil after adding shape
        } else if (tool === 'circle') {
            canvasRef.current?.addCircle();
            setActiveTool('pencil');
        } else {
            setActiveTool(tool);
        }
    };

    const handleUploadImage = (e) => {
        const file = e.target.files[0];
        if (file) {
            canvasRef.current?.addImage(file);
        }
    };

    const handleAIAction = () => {
        alert("AI Magic! This would process the canvas content.");
    };

    const handleSend = () => {
        const dataURL = canvasRef.current?.getDataURL();
        console.log("Sending Image:", dataURL);
        alert("Image sent! (Check console for DataURL)");
    };

    const handleUndo = () => {
        canvasRef.current?.undo();
    };

    const handleRedo = () => {
        canvasRef.current?.redo();
    };

    return (
        <div className="app-container">
            <header>
                <h1>Visual Interaction Chat</h1>
            </header>

            <div className="canvas-wrapper">
                <Toolbar
                    activeTool={activeTool}
                    onSelectTool={handleToolSelect}
                    onColorChange={setBrushColor}
                    onUploadImage={handleUploadImage}
                    onAIAction={handleAIAction}
                    onSend={handleSend}
                    onUndo={handleUndo}
                    onRedo={handleRedo}
                />
                <CanvasBoard
                    ref={canvasRef}
                    activeTool={activeTool}
                    brushColor={brushColor}
                />
            </div>
        </div>
    )
}

export default App
