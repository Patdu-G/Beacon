// Lets a web preview be built for a sub-folder (EXPO_BASE_URL=/Beacon/mobile-preview). Phones ignore this.
module.exports = ({ config }) => ({
  ...config,
  experiments: { ...config.experiments, baseUrl: process.env.EXPO_BASE_URL || '' },
});
