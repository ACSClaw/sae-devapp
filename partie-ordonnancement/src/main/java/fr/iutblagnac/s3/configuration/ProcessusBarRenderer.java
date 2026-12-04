package fr.iutblagnac.s3.configuration;

import com.flexganttfx.model.ActivityRef;
import com.flexganttfx.model.activity.MutableActivityBase;
import com.flexganttfx.view.graphics.ActivityBounds;
import com.flexganttfx.view.graphics.GraphicsBase;
import com.flexganttfx.view.graphics.renderer.ActivityBarRenderer;
import com.flexganttfx.view.util.Position;
import javafx.application.Platform;
import javafx.geometry.VPos;
import javafx.scene.canvas.GraphicsContext;
import javafx.scene.control.Tooltip;
import javafx.scene.input.MouseEvent;
import javafx.scene.paint.Color;
import javafx.scene.text.Font;
import javafx.scene.text.FontWeight;
import javafx.scene.text.TextAlignment;

public class ProcessusBarRenderer extends ActivityBarRenderer<MutableActivityBase<String>> {

    private static final Font FONT_EXEC = Font.font("System", FontWeight.BOLD, 12);
    private static final Font FONT_ATTENTE = Font.font("System", FontWeight.NORMAL, 11.5);

    private final Tooltip tooltip = new Tooltip();
    private Tranche hoveredTranche = null;
    private double lastScreenX;
    private double lastScreenY;

    public ProcessusBarRenderer(GraphicsBase<?> graphics) {
        super(graphics, "Processus");
        setBarHeight(26);

        tooltip.setStyle(
                "-fx-background-color: white;" +
                        "-fx-text-fill: #0F172A;" +
                        "-fx-font-size: 12px;" +
                        "-fx-padding: 8 12 8 12;" +
                        "-fx-background-radius: 8;" +
                        "-fx-border-color: #CBD5E1;" +
                        "-fx-border-radius: 8;" +
                        "-fx-effect: dropshadow(gaussian, rgba(0,0,0,0.18), 10, 0, 0, 3);"
        );

        graphics.addEventFilter(MouseEvent.MOUSE_MOVED, e -> {
            lastScreenX = e.getScreenX();
            lastScreenY = e.getScreenY();
            if (hoveredTranche != null && tooltip.isShowing()) {
                tooltip.setAnchorX(lastScreenX + 14);
                tooltip.setAnchorY(lastScreenY + 14);
            }
        });

        graphics.addEventFilter(MouseEvent.MOUSE_EXITED, e -> {
            hoveredTranche = null;
            tooltip.hide();
        });
    }

    @Override
    protected ActivityBounds drawActivity(ActivityRef<MutableActivityBase<String>> activityRef,
                                          Position position, GraphicsContext gc, double x, double y, double w,
                                          double h, boolean selected, boolean hover, boolean highlighted,
                                          boolean pressed) {

        MutableActivityBase<String> act = activityRef.getActivity();
        if (!(act instanceof Tranche tranche)) {
            return super.drawActivity(activityRef, position, gc, x, y, w, h, selected, hover, highlighted, pressed);
        }

        if (hover) {
            if (hoveredTranche != tranche) {
                hoveredTranche = tranche;
                actualiserTooltip();
            }
        } else if (hoveredTranche == tranche) {
            hoveredTranche = null;
            actualiserTooltip();
        }

        double bh = Math.min(getBarHeight(), Math.max(12, h - 6));
        double my = y + (h - bh) / 2.0;

        gc.save();
        try {
            if (tranche.getType() == Tranche.Type.SOUMISSION) {
                double demi = bh * 0.38;
                gc.setStroke(hover || selected ? Color.web("#2563EB") : Color.web("#4B5563"));
                gc.setLineWidth(hover ? 4.5 : 3.5);
                gc.strokeLine(x - demi * 0.7, my + bh / 2.0 + demi, x + demi * 0.7, my + bh / 2.0 - demi);
                return new ActivityBounds(activityRef, x - 7, my, 14, bh);
            }

            double bx = x + 1;
            double bw = Math.max(2, w - 2);
            double arc = 8;

            boolean estExec = (tranche.getType() == Tranche.Type.EXECUTION);

            if (estExec) {
                gc.setFill(hover ? Color.web("#DBEAFE") : Color.web("#EFF6FF"));
                gc.setStroke(selected || hover ? Color.web("#2563EB") : Color.web("#60A5FA"));
                gc.setLineWidth(selected || hover ? 1.8 : 1.2);
            } else {
                gc.setFill(hover ? Color.web("#F1F5F9") : Color.web("#FFFFFF"));
                gc.setStroke(selected || hover ? Color.web("#475569") : Color.web("#94A3B8"));
                gc.setLineWidth(selected || hover ? 1.5 : 1.1);
                gc.setLineDashes(5, 4);
            }

            gc.fillRoundRect(bx, my, bw, bh, arc, arc);
            gc.strokeRoundRect(bx, my, bw, bh, arc, arc);
            gc.setLineDashes(null);

            String texte = tranche.getName();
            double visibleStart = Math.max(0, bx);
            double visibleEnd = Math.min(gc.getCanvas().getWidth(), bx + bw);
            double visibleWidth = visibleEnd - visibleStart;

            if (texte != null && visibleWidth >= 24) {
                gc.setFont(estExec ? FONT_EXEC : FONT_ATTENTE);
                gc.setFill(estExec ? Color.web("#0F172A") : Color.web("#64748B"));
                gc.setTextAlign(TextAlignment.CENTER);
                gc.setTextBaseline(VPos.CENTER);
                gc.fillText(texte, visibleStart + visibleWidth / 2.0, my + bh / 2.0, visibleWidth - 8);
            }

            return new ActivityBounds(activityRef, bx, my, bw, bh);
        } finally {
            gc.restore();
        }
    }

    private void actualiserTooltip() {
        Platform.runLater(() -> {
            GraphicsBase<?> graphics = getGraphics();
            if (hoveredTranche == null || graphics.getScene() == null || graphics.getScene().getWindow() == null) {
                tooltip.hide();
            } else {
                tooltip.setText(hoveredTranche.formaterInfobulle());
                tooltip.show(graphics.getScene().getWindow(), lastScreenX + 14, lastScreenY + 14);
            }
        });
    }
}