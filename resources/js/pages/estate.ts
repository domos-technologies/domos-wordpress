import { startWhenReady } from '@/alpine';
import { plugin as lottiePlugin } from '@/components/lottie-icon';
import { plugin as sliderPlugin } from '@/components/slider';
import { plugin as lightboxPlugin } from '@/components/lightbox';
import { plugin as portfolioPlugin } from '@/components/portfolio';
import { plugin as starButtonPlugin } from '@/components/star-button';
import Autosize from '@marcreichel/alpine-autosize';

startWhenReady([lottiePlugin, sliderPlugin, lightboxPlugin, starButtonPlugin, Autosize, portfolioPlugin]);
