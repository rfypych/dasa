import {Composition} from 'remotion';
import {SheetStyles, StyleSolo} from './Sheets.jsx';
import {Main, TOTAL} from './Main.jsx';

// Desain & render 1080x1920, 60 fps.
const V = {fps: 60, width: 1080, height: 1920};
export const Root = () => (
	<>
		<Composition id="Main" component={Main} durationInFrames={Math.round(TOTAL * 60)} {...V} />
		<Composition id="SheetStyles" component={SheetStyles} durationInFrames={156} {...V} />
		<Composition id="SheetLanded" component={SheetStyles} durationInFrames={1} defaultProps={{tFix: 1.45}} {...V} />
		<Composition id="SheetDescent" component={SheetStyles} durationInFrames={1} defaultProps={{tFix: 0.55}} {...V} />
		<Composition id="StyleSolo" component={StyleSolo} durationInFrames={156} fps={60} width={540} height={960} defaultProps={{i: 0}} />
	</>
);
