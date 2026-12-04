#!/usr/bin/env bash
set -euo pipefail

# ==============================================================================
# Rutas del Pacífico — Frame Sequence Builder (ffmpeg -> WebP + manifest.json)
#
# Usage:
#   Mode A (from your own MP4 video):
#     ./scripts/build_frames.sh --video my_fleet_video.mp4 --fps 24 --max-frames 120 --width 1600
#
#   Mode B (rebuild 100-frame cinematic sequence from the 5 local renders):
#     ./scripts/build_frames.sh --from-renders
# ==============================================================================

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
REPO_ROOT="$(cd "$SCRIPT_DIR/.." && pwd)"
RENDERS_DIR="$REPO_ROOT/html/assets/renders"
FRAMES_DIR="$REPO_ROOT/html/assets/frames"
MANIFEST_PATH="$FRAMES_DIR/manifest.json"

MODE="from-renders"
VIDEO_PATH=""
FPS=24
MAX_FRAMES=120
WIDTH=1600
HEIGHT=900
QUALITY=82

usage() {
  cat <<'EOF'
Usage:
  ./scripts/build_frames.sh --video <path.mp4> [--fps 24] [--max-frames 120] [--width 1600] [--quality 82]
  ./scripts/build_frames.sh --from-renders [--width 1600] [--quality 82]
EOF
}

while [[ $# -gt 0 ]]; do
  case "$1" in
    --video)
      MODE="video"
      VIDEO_PATH="${2:-}"
      shift 2
      ;;
    --from-renders)
      MODE="from-renders"
      shift
      ;;
    --fps)
      FPS="${2:-24}"
      shift 2
      ;;
    --max-frames)
      MAX_FRAMES="${2:-120}"
      shift 2
      ;;
    --width)
      WIDTH="${2:-1600}"
      HEIGHT=$(( WIDTH * 9 / 16 ))
      shift 2
      ;;
    --quality)
      QUALITY="${2:-82}"
      shift 2
      ;;
    -h|--help)
      usage
      exit 0
      ;;
    *)
      echo "Unknown option: $1" >&2
      usage >&2
      exit 1
      ;;
  esac
done

if ! command -v ffmpeg >/dev/null 2>&1; then
  echo "Error: ffmpeg is required. Install with: sudo apt install ffmpeg" >&2
  exit 1
fi

mkdir -p "$FRAMES_DIR"
rm -f "$FRAMES_DIR"/frame_*.webp

if [[ "$MODE" == "video" ]]; then
  if [[ -z "$VIDEO_PATH" || ! -f "$VIDEO_PATH" ]]; then
    echo "Error: video file not found: $VIDEO_PATH" >&2
    exit 1
  fi

  echo "[build_frames] Extracting up to $MAX_FRAMES WebP frames (${WIDTH}x${HEIGHT}) from $VIDEO_PATH..."
  ffmpeg -y -v error -i "$VIDEO_PATH" \
    -vf "fps=${FPS},scale=${WIDTH}:${HEIGHT}:force_original_aspect_ratio=increase,crop=${WIDTH}:${HEIGHT}" \
    -frames:v "$MAX_FRAMES" \
    -c:v libwebp -quality "$QUALITY" -compression_level 5 \
    "$FRAMES_DIR/frame_%03d.webp"
else
  SCENES=(
    "$RENDERS_DIR/scene_01_highway.webp"
    "$RENDERS_DIR/scene_02_xray_hud.webp"
    "$RENDERS_DIR/scene_03_qr_cargo.webp"
    "$RENDERS_DIR/scene_04_intermodal_hub.webp"
    "$RENDERS_DIR/scene_05_flagship_fleet.webp"
  )

  for img in "${SCENES[@]}"; do
    if [[ ! -f "$img" ]]; then
      echo "Error: missing master render: $img" >&2
      exit 1
    fi
  done

  UPSCALE_W=$(( WIDTH * 2 ))
  UPSCALE_H=$(( HEIGHT * 2 ))
  echo "[build_frames] Building 100-frame cinematic sequence (${WIDTH}x${HEIGHT}) from 5 master renders..."

  FILTER_COMPLEX="\
[0:v]scale=${UPSCALE_W}:${UPSCALE_H}:flags=lanczos,zoompan=z='1.0+0.07*on/21':x='iw*0.58-(iw/zoom)*0.58':y='ih*0.50-(ih/zoom)*0.50':d=22:s=${WIDTH}x${HEIGHT}:fps=20,settb=1/20,setpts=PTS-STARTPTS,format=rgb24[v0];\
[1:v]scale=${UPSCALE_W}:${UPSCALE_H}:flags=lanczos,zoompan=z='1.0+0.08*on/24':x='iw*0.60-(iw/zoom)*0.60':y='ih*0.48-(ih/zoom)*0.48':d=25:s=${WIDTH}x${HEIGHT}:fps=20,settb=1/20,setpts=PTS-STARTPTS,format=rgb24[v1];\
[2:v]scale=${UPSCALE_W}:${UPSCALE_H}:flags=lanczos,zoompan=z='1.0+0.09*on/24':x='iw*0.66-(iw/zoom)*0.66':y='ih*0.48-(ih/zoom)*0.48':d=25:s=${WIDTH}x${HEIGHT}:fps=20,settb=1/20,setpts=PTS-STARTPTS,format=rgb24[v2];\
[3:v]scale=${UPSCALE_W}:${UPSCALE_H}:flags=lanczos,zoompan=z='1.0+0.08*on/24':x='iw*0.62-(iw/zoom)*0.62':y='ih*0.52-(ih/zoom)*0.52':d=25:s=${WIDTH}x${HEIGHT}:fps=20,settb=1/20,setpts=PTS-STARTPTS,format=rgb24[v3];\
[4:v]scale=${UPSCALE_W}:${UPSCALE_H}:flags=lanczos,zoompan=z='max(1.0,1.07-0.07*on/22)':x='iw*0.58-(iw/zoom)*0.58':y='ih*0.52-(ih/zoom)*0.52':d=23:s=${WIDTH}x${HEIGHT}:fps=20,settb=1/20,setpts=PTS-STARTPTS,format=rgb24[v4];\
[v0][v1]xfade=transition=fade:duration=0.25:offset=0.85[x01];\
[x01][v2]xfade=transition=fade:duration=0.25:offset=1.85[x02];\
[x02][v3]xfade=transition=fade:duration=0.25:offset=2.85[x03];\
[x03][v4]xfade=transition=fade:duration=0.25:offset=3.85[vout]"

  ffmpeg -y -v error \
    -i "${SCENES[0]}" -i "${SCENES[1]}" -i "${SCENES[2]}" -i "${SCENES[3]}" -i "${SCENES[4]}" \
    -filter_complex "$FILTER_COMPLEX" \
    -map "[vout]" -frames:v 100 \
    -c:v libwebp -quality "$QUALITY" -compression_level 5 \
    "$FRAMES_DIR/frame_%03d.webp"
fi

TOTAL_FRAMES=$(find "$FRAMES_DIR" -maxdepth 1 -name 'frame_*.webp' | wc -l | tr -d ' ')
if [[ "$TOTAL_FRAMES" -lt 1 ]]; then
  echo "Error: no frames generated." >&2
  exit 1
fi

cat > "$MANIFEST_PATH" <<EOF
{
  "totalFrames": ${TOTAL_FRAMES},
  "width": ${WIDTH},
  "height": ${HEIGHT},
  "padLength": 3,
  "pattern": "assets/frames/frame_{index}.webp",
  "sourceMode": "${MODE}",
  "keyframeIndexes": [0, 27, 49, 71, 94],
  "masters": [
    "assets/renders/scene_01_highway.webp",
    "assets/renders/scene_02_xray_hud.webp",
    "assets/renders/scene_03_qr_cargo.webp",
    "assets/renders/scene_04_intermodal_hub.webp",
    "assets/renders/scene_05_flagship_fleet.webp"
  ]
}
EOF

echo "[build_frames] Done: ${TOTAL_FRAMES} WebP frames + manifest.json written to $FRAMES_DIR"
