import React from 'react';
import { Pen, Eraser, Circle, Square, Image as ImageIcon, Sparkles, Send, Undo2, Redo2 } from 'lucide-react';

const Toolbar = ({ activeTool, onSelectTool, onColorChange, onUploadImage, onAIAction, onSend, onUndo, onRedo }) => {
    return (
        <div className="toolbar">
            <div className="toolbar-group">
                <button
                    className={`tool-btn ${activeTool === 'pencil' ? 'active' : ''}`}
                    onClick={() => onSelectTool('pencil')}
                    title="Pencil"
                >
                    <Pen size={20} />
                </button>
                <button
                    className={`tool-btn ${activeTool === 'eraser' ? 'active' : ''}`}
                    onClick={() => onSelectTool('eraser')}
                    title="Eraser"
                >
                    <Eraser size={20} />
                </button>
            </div>

            <div className="toolbar-divider" />

            <div className="toolbar-group">
                <button
                    className="tool-btn"
                    onClick={() => onSelectTool('circle')}
                    title="Add Circle"
                >
                    <Circle size={20} />
                </button>
                <button
                    className="tool-btn"
                    onClick={() => onSelectTool('rectangle')}
                    title="Add Rectangle"
                >
                    <Square size={20} />
                </button>
            </div>

            <div className="toolbar-divider" />

            <div className="toolbar-group">
                <label className="tool-btn input-label" title="Upload Image">
                    <ImageIcon size={20} />
                    <input
                        type="file"
                        accept="image/*"
                        onChange={onUploadImage}
                        style={{ display: 'none' }}
                    />
                </label>
            </div>

            <div className="toolbar-divider" />

            <div className="toolbar-group">
                <input
                    type="color"
                    className="color-picker"
                    onChange={(e) => onColorChange(e.target.value)}
                    defaultValue="#000000"
                />
            </div>

            <div className="toolbar-divider" />

            <div className="toolbar-group">
                <button
                    className="tool-btn"
                    onClick={onUndo}
                    title="Undo"
                >
                    <Undo2 size={20} />
                </button>
                <button
                    className="tool-btn"
                    onClick={onRedo}
                    title="Redo"
                >
                    <Redo2 size={20} />
                </button>
            </div>

            <div className="toolbar-spacer" />

            <button
                className="tool-btn ai-btn"
                onClick={onAIAction}
                title="AI Magic"
            >
                <Sparkles size={20} />
            </button>

            <button
                className="tool-btn send-btn"
                onClick={onSend}
                title="Send"
            >
                <Send size={20} />
            </button>
        </div>
    );
};

export default Toolbar;
